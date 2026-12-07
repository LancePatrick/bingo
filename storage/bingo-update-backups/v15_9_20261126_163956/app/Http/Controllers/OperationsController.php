<?php
namespace App\Http\Controllers;
use App\Services\BingoSettings;
use App\Services\BingoEngine;
use App\Services\CashRequestService;
use App\Services\Money;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use DomainException;
class OperationsController {
    private function admin(Request $request):void {abort_unless($request->user()->role==='admin',403);}
    public function processCash(Request $request,CashRequestService $cash,WalletService $wallet) {
        $this->admin($request);
        abort_unless(config('bingo.manual_load_enabled'),403,'Manual load is not currently enabled');
        $data=$request->validate(['request_id'=>'required|integer|exists:cash_requests,id','decision'=>'required|in:approved,rejected','admin_note'=>'required|string|min:6|max:1000']);
        try{$cash->process((int)$data['request_id'],$request->user()->id,$data['decision'],$data['admin_note'],$wallet);}
        catch(DomainException $e){throw ValidationException::withMessages(['request_id'=>$e->getMessage()]);}
        return back()->with('success','Request '.$data['decision']);
    }
    public function directCredit(Request $request, \App\Services\CompanyCreditService $credits, WalletService $wallet) {
        $this->admin($request);
        abort_unless(config('bingo.manual_load_enabled'), 403, 'Manual wallet funding is disabled.');
        $data = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
            'recipient_role' => ['required', 'in:agent,player'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000', 'regex:/^\d{1,7}(?:\.\d{1,2})?$/'],
            'reference' => ['required', 'string', 'min:6', 'max:100', 'regex:/^[A-Za-z0-9][A-Za-z0-9_.-]{5,99}$/'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $recipient = DB::table('users')->where('id', (int) $data['recipient_id'])->first();
        if (!$recipient || $recipient->role !== $data['recipient_role']) {
            throw ValidationException::withMessages(['recipient_id' => 'Recipient type does not match this load form.']);
        }
        if ($recipient->role === 'agent' && ((int)$recipient->agent_level !== 1 || $recipient->parent_agent_id !== null)) {
            throw ValidationException::withMessages(['recipient_id' => 'Company may load Level 1 agents only.']);
        }
        if ($recipient->role === 'player' && $recipient->parent_agent_id !== null) {
            throw ValidationException::withMessages(['recipient_id' => 'Company may load direct players only. Agent-linked players must be loaded by their direct agent.']);
        }
        try {
            $credits->credit((int) $request->user()->id, (int) $recipient->id, Money::cents((string) $data['amount']), $data['reference'], $data['note'] ?? null, $wallet);
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['reference' => $e->getMessage()]);
        }
        return redirect()->route('portal.section', 'manual-loads')->with('success', 'Company load credited to '.$recipient->name.'. No admin wallet was debited.');
    }
    public function settings(Request $request,BingoSettings $settings) {
        $this->admin($request);
        $data=$request->validate(['card_price_cents'=>'required|integer|min:100|max:100000','betting_seconds'=>'required|integer|min:30|max:300','draw_seconds'=>'required|integer|min:3|max:30','prize_pool_percent'=>'required|numeric|min:0|max:95','commission_pool_percent'=>'required|numeric|min:0|max:20','next_pattern'=>'required|in:all,rotate,corners,line,x,checkered,plus,blackout','minimum_pool_stake_cents'=>'required|integer|min:0|max:100000000','low_pool_bonus_percent'=>'required|numeric|min:0|max:95','low_pool_bonus_prize_cents'=>'required|integer|min:100|max:10000000']);
        foreach(['prize_pool','commission_pool','low_pool_bonus'] as $pool){
            $pct=(string)$data[$pool.'_percent'];
            if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/',$pct))throw ValidationException::withMessages([$pool.'_percent'=>'Use at most two decimal places']);
            $data[$pool.'_bp']=(int)round((float)$pct*100);unset($data[$pool.'_percent']);
        }
        try{$settings->save($data,$request->user()->id);}catch(DomainException $e){throw ValidationException::withMessages(['prize_pool_bp'=>$e->getMessage()]);}
        return back()->with('success','Settings saved. Changes apply to future rounds.');
    }
    public function rate(Request $request, \App\Services\CommissionRateManagement $management) {
        $actor=$request->user();
        abort_unless(in_array($actor->role,['admin','agent'],true),403);
        $data=$request->validate([
            'agent_id'=>['required','integer','exists:users,id'],
            'rate_percent'=>['required','regex:/^(?:100(?:\.0{1,4})?|\d{1,2}(?:\.\d{1,4})?)$/D'],
            'max_child_percent'=>['required','regex:/^(?:100(?:\.0{1,4})?|\d{1,2}(?:\.\d{1,4})?)$/D'],
            
        ]);
        try {
            $management->update((int)$actor->id,(int)$data['agent_id'],
                \App\Services\CommissionFourDecimal::parse((string)$data['rate_percent']),
                \App\Services\CommissionFourDecimal::parse((string)$data['max_child_percent']));
        } catch(DomainException $e) {
            throw ValidationException::withMessages(['rate_percent'=>$e->getMessage()]);
        }
        return back()->with('success','Commission controls updated for future bets only.');
    }
    public function mode(Request $request) {
        $this->admin($request);
        $data=$request->validate(['mode'=>'required|in:automatic,manual']);
        DB::transaction(function()use($request,$data){
            $round=DB::table('bingo_rounds')->orderByDesc('id')->lockForUpdate()->first();
            if(!$round || $round->state!=='betting' || now()->greaterThanOrEqualTo($round->betting_ends_at))throw ValidationException::withMessages(['mode'=>'Can change mode only while bets are open']);
            if ((int)($round->payout_rule_version??1)===3 && $data['mode']!=='automatic') throw ValidationException::withMessages(['mode'=>'New Bingo rounds use verified automatic draws only.']);
            DB::table('bingo_rounds')->where('id',$round->id)->update(['mode'=>$data['mode'],'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$request->user()->id,'action'=>'draw_mode_changed','details'=>json_encode(['round_id'=>$round->id,'mode'=>$data['mode']]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('success','Round draw mode updated and visible to players');
    }
    public function draw(Request $request,BingoEngine $engine) {
        $this->admin($request);
        $data=$request->validate(['ball'=>'required|integer|min:1|max:75']);
        try{$engine->tick((int)$data['ball'],$request->user()->id);}catch(DomainException $e){throw ValidationException::withMessages(['ball'=>$e->getMessage()]);}
        return back()->with('success','Manual ball call recorded');
    }
}
