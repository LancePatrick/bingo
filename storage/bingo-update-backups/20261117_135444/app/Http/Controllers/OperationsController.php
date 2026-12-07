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
    public function directCredit(Request $request,WalletService $wallet) {
        $this->admin($request);abort_unless(app()->environment('local'),403,'Direct test credit is available locally only');
        $data=$request->validate(['email'=>'required|email|exists:users,email','amount'=>['required','numeric','min:1','max:100000','regex:/^\d{1,6}(?:\.\d{1,2})?$/'],'reference'=>'required|string|min:6|max:100']);
        $user=DB::table('users')->where('email',$data['email'])->first();
        try{$amount=Money::cents((string)$data['amount']);$wallet->adjust((int)$user->id,$amount,'admin_test_credit','test:'.$data['reference'],$request->user()->id);}
        catch(DomainException $e){throw ValidationException::withMessages(['amount'=>$e->getMessage()]);}
        DB::table('audit_events')->insert(['actor_id'=>$request->user()->id,'action'=>'admin_test_credit','details'=>json_encode(['email'=>$user->email,'amount_cents'=>$amount,'reference'=>$data['reference']]),'ip_address'=>$request->ip(),'created_at'=>now(),'updated_at'=>now()]);
        return back()->with('success','Test wallet credit recorded');
    }
    public function settings(Request $request,BingoSettings $settings) {
        $this->admin($request);
        $data=$request->validate(['card_price_cents'=>'required|integer|min:100|max:100000','side_price_cents'=>'required|integer|min:100|max:100000','betting_seconds'=>'required|integer|min:30|max:300','draw_seconds'=>'required|integer|min:3|max:30','prize_pool_percent'=>'required|numeric|min:0|max:95','commission_pool_percent'=>'required|numeric|min:0|max:20','side_pool_percent'=>'required|numeric|min:0|max:95','next_pattern'=>'required|in:rotate,corners,line,x,checkered,plus,blackout']);
        foreach(['prize_pool','commission_pool','side_pool'] as $pool){
            $pct=(string)$data[$pool.'_percent'];
            if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/',$pct))throw ValidationException::withMessages([$pool.'_percent'=>'Use at most two decimal places']);
            $data[$pool.'_bp']=(int)round((float)$pct*100);unset($data[$pool.'_percent']);
        }
        try{$settings->save($data,$request->user()->id);}catch(DomainException $e){throw ValidationException::withMessages(['prize_pool_bp'=>$e->getMessage()]);}
        return back()->with('success','Settings saved. Changes apply to future rounds.');
    }
    public function rate(Request $request) {
        $actor=$request->user();abort_unless(in_array($actor->role,['admin','agent'],true),403);
        $data=$request->validate(['agent_id'=>'required|integer|exists:users,id','rate_percent'=>'required|numeric|min:0|max:100']);
        if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/',(string)$data['rate_percent']))throw ValidationException::withMessages(['rate_percent'=>'Use at most two decimal places']);
        $rate=(int)round((float)$data['rate_percent']*100);
        $target=DB::table('users')->where('id',$data['agent_id'])->first();abort_unless($target && $target->role==='agent',422);
        if($actor->role==='admin'){abort_unless((int)$target->agent_level===1,403,'Admin sets Level 1 rates');}
        else {abort_unless((int)$target->parent_agent_id===$actor->id && (int)$target->agent_level===(int)$actor->agent_level+1,403,'Only direct downline rates can be set');}
        DB::transaction(function()use($actor,$target,$rate){
            DB::table('commission_rates')->updateOrInsert(['agent_id'=>$target->id],['rate_bp'=>$rate,'set_by'=>$actor->id,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$actor->id,'action'=>'commission_rate_changed','details'=>json_encode(['agent_id'=>$target->id,'rate_bp'=>$rate]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('success','Commission share updated (future bets only)');
    }
    public function mode(Request $request) {
        $this->admin($request);
        $data=$request->validate(['mode'=>'required|in:automatic,manual']);
        DB::transaction(function()use($request,$data){
            $round=DB::table('bingo_rounds')->orderByDesc('id')->lockForUpdate()->first();
            if(!$round || $round->state!=='betting' || now()->greaterThanOrEqualTo($round->betting_ends_at))throw ValidationException::withMessages(['mode'=>'Can change mode only while bets are open']);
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
