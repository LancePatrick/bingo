<?php
namespace App\Http\Controllers;
use App\Services\CashRequestService;
use App\Services\WalletService;
use App\Services\Money;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class WalletController {
    public function index(Request $request,WalletService $wallet) {
        if ($request->user()->role === 'admin') return redirect()->route('portal.section', 'manual-loads');
        $userId=$request->user()->id;
        $balance=$wallet->balance($userId);
        $reports=app(\App\Services\ReportingService::class);
        $filters=$reports->filters($request);
        $entries=$reports->dates(DB::table('wallet_entries as e')->join('wallets as w','w.id','=','e.wallet_id')->where('w.user_id',$userId),'e.created_at',$filters)->orderByDesc('e.id')->paginate(30,['e.*'],'ledger_page')->withQueryString();
        $cash=$reports->dates(DB::table('cash_requests as c')
            ->leftJoin('users as p','p.id','=','c.processed_by')
            ->where('c.user_id',$userId),'c.created_at',$filters)
            ->orderByDesc('c.id')->limit(50)
            ->get(['c.*','p.name as processor_name','p.role as processor_role']);
        $withdrawalHandler = $request->user()->role==='player' && $request->user()->parent_agent_id
            ? 'your direct agent' : 'the administrator';
        return view('wallet',compact('balance','entries','cash','withdrawalHandler'));
    }
    public function request(Request $request,CashRequestService $cash,WalletService $wallet) {
        abort_unless(in_array($request->user()->role, ['agent', 'player'], true), 403);
        $data=$request->validate(['kind'=>'required|in:load,withdrawal','amount'=>['required','numeric','min:1','max:1000000','regex:/^\d{1,7}(?:\.\d{1,2})?$/'],'channel'=>'required|in:gcash,maya,qrph,bank,cash','external_reference'=>'nullable|string|max:120','note'=>'nullable|string|max:1000','receipt'=>['nullable','file','mimes:jpg,jpeg,png,pdf','max:5120']]);
        if(!config('bingo.manual_load_enabled'))throw ValidationException::withMessages(['amount'=>'Manual cash requests are not currently available']);
        if($data['kind']==='withdrawal'&&strlen(trim($data['note']??''))<5)throw ValidationException::withMessages(['note'=>'Enter a valid payout destination']);
        if($data['kind']==='load'&&blank($data['external_reference']??null))throw ValidationException::withMessages(['external_reference'=>'Please enter a transfer or payment reference']);
        $receiptPath=null;
        if($data['kind']==='load' && $request->hasFile('receipt')){
            $uploaded=$request->file('receipt');
            $folder=storage_path('app/private/bingo-receipts');
            if(!is_dir($folder) && !mkdir($folder,0700,true) && !is_dir($folder)){
                throw ValidationException::withMessages(['receipt'=>'Unable to store the receipt securely.']);
            }
            $name=(string)\Illuminate\Support\Str::uuid().'.'.$uploaded->extension();
            $uploaded->move($folder,$name);
            $receiptPath=$name;
        }
        try{$cash->create($request->user()->id,$data['kind'],Money::cents((string)$data['amount']),$data['channel'],$data['external_reference']??null,$data['note']??null,$wallet,$receiptPath);}
        catch(\Throwable $e){
            if($receiptPath && is_file(storage_path('app/private/bingo-receipts/'.$receiptPath))) @unlink(storage_path('app/private/bingo-receipts/'.$receiptPath));
            if($e instanceof \Illuminate\Database\UniqueConstraintViolationException)throw ValidationException::withMessages(['external_reference'=>'This payment reference has already been submitted for this channel.']);
            if($e instanceof DomainException)throw ValidationException::withMessages(['amount'=>$e->getMessage()]);
            throw $e;
        }
        return redirect('/wallet')->with('success',$data['kind']==='load'
            ? 'Manual load submitted for administrator verification'
            : 'Withdrawal requested. The amount was reserved immediately and is awaiting '.$this->handlerLabel($request).'.');
    }

    private function handlerLabel(Request $request): string {
        return $request->user()->role==='player' && $request->user()->parent_agent_id
            ? 'your direct agentâ€™s approval' : 'administrator approval';
    }
}
