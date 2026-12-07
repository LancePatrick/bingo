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
        $entries=DB::table('wallet_entries as e')->join('wallets as w','w.id','=','e.wallet_id')->where('w.user_id',$userId)->orderByDesc('e.id')->paginate(30,['e.*'],'ledger_page');
        $cash=DB::table('cash_requests')->where('user_id',$userId)->orderByDesc('id')->limit(50)->get();
        return view('wallet',compact('balance','entries','cash'));
    }
    public function request(Request $request,CashRequestService $cash,WalletService $wallet) {
        abort_unless(in_array($request->user()->role, ['agent', 'player'], true), 403);
        $data=$request->validate(['kind'=>'required|in:load,withdrawal','amount'=>['required','numeric','min:1','max:1000000','regex:/^\d{1,7}(?:\.\d{1,2})?$/'],'channel'=>'required|in:gcash,maya,qrph,bank,cash','external_reference'=>'nullable|string|max:120','note'=>'nullable|string|max:1000']);
        if(!config('bingo.manual_load_enabled'))throw ValidationException::withMessages(['amount'=>'Manual cash requests are not currently available']);
        if($data['kind']==='withdrawal'&&strlen(trim($data['note']??''))<5)throw ValidationException::withMessages(['note'=>'Enter a valid payout destination']);
        if($data['kind']==='load'&&blank($data['external_reference']??null))throw ValidationException::withMessages(['external_reference'=>'Please enter a transfer or payment reference']);
        try{$cash->create($request->user()->id,$data['kind'],Money::cents((string)$data['amount']),$data['channel'],$data['external_reference']??null,$data['note']??null,$wallet);}
        catch(DomainException $e){throw ValidationException::withMessages(['amount'=>$e->getMessage()]);}
        return redirect('/wallet')->with('success',$data['kind']==='load'?'Manual load submitted for admin verification':'Withdrawal requested and balance reserved');
    }
}
