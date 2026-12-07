<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;
final class CashRequestService {
    public function create(int $userId,string $kind,int $amount,string $channel,?string $externalReference,?string $note,WalletService $wallet,?string $receiptPath=null): string {
        if(!in_array($kind,['load','withdrawal'],true)||$amount<100||$amount>100000000)throw new DomainException('Amount must be between ₱1 and ₱1,000,000');
        if(!in_array($channel,['gcash','maya','qrph','bank','cash'],true))throw new DomainException('Unsupported funding channel');
        if($kind==='load' && (!$externalReference || strlen(trim($externalReference))<4))throw new DomainException('Enter your payment reference');
        return DB::transaction(function()use($userId,$kind,$amount,$channel,$externalReference,$note,$wallet,$receiptPath){
            $uuid=(string)Str::uuid();
            if($kind==='withdrawal')$wallet->adjust($userId,-$amount,'withdrawal_hold','hold:'.$uuid,$userId);
            DB::table('cash_requests')->insert(['request_uuid'=>$uuid,'user_id'=>$userId,'kind'=>$kind,'status'=>'pending','amount_cents'=>$amount,'channel'=>$channel,'external_reference'=>$externalReference?:null,'request_note'=>$note,'receipt_path'=>$receiptPath,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$userId,'action'=>'cash_request_submitted','details'=>json_encode(['uuid'=>$uuid,'kind'=>$kind,'amount_cents'=>$amount,'channel'=>$channel]),'created_at'=>now(),'updated_at'=>now()]);
            return $uuid;
        },3);
    }
    public function process(int $requestId,int $adminId,string $decision,?string $note,WalletService $wallet): void {
        if(!in_array($decision,['approved','rejected'],true))throw new DomainException('Invalid decision');
        DB::transaction(function()use($requestId,$adminId,$decision,$note,$wallet){
            $request=DB::table('cash_requests')->where('id',$requestId)->lockForUpdate()->first();
            if(!$request || $request->status!=='pending')throw new DomainException('Request was already processed or does not exist');
            if($request->kind==='load' && $decision==='approved'){
                $wallet->adjust((int)$request->user_id,(int)$request->amount_cents,'manual_load','load:'.$request->request_uuid,$adminId);
            }
            if($request->kind==='withdrawal' && $decision==='rejected'){
                $wallet->adjust((int)$request->user_id,(int)$request->amount_cents,'withdrawal_refund','refund:'.$request->request_uuid,$adminId);
            }
            DB::table('cash_requests')->where('id',$requestId)->update(['status'=>$decision,'processed_by'=>$adminId,'admin_note'=>$note,'processed_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$adminId,'action'=>'cash_request_'.$decision,'details'=>json_encode(['uuid'=>$request->request_uuid,'kind'=>$request->kind,'user_id'=>$request->user_id,'amount_cents'=>$request->amount_cents]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
    }
}
