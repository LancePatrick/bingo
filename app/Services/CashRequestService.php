<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use DomainException;
final class CashRequestService {
    public function create(int $userId,string $kind,int $amount,string $channel,?string $externalReference,?string $note,WalletService $wallet,?string $receiptPath=null): string {
        if(!in_array($kind,['load','withdrawal'],true)||$amount<100||$amount>100000000)throw new DomainException('Amount must be between ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â±1 and ÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â€šÂ¬Ã…Â¡Ãƒâ€šÃ‚Â±1,000,000');
        if(!in_array($channel,['gcash','maya','qrph','bank','cash'],true))throw new DomainException('Unsupported funding channel');
        if($kind==='load' && (!$externalReference || strlen(trim($externalReference))<4))throw new DomainException('Enter your payment reference');
        if($kind==='withdrawal'){
            $account=DB::table('users')->where('id',$userId)->first(['role','agent_level']);
            if($account && $account->role==='agent' && !in_array((int)$account->agent_level,[1,2,3],true)){
                throw new DomainException('Only Level 1 to Level 3 agent withdrawals are supported');
            }
        }
        return DB::transaction(function()use($userId,$kind,$amount,$channel,$externalReference,$note,$wallet,$receiptPath){
            $uuid=(string)Str::uuid();
            if($kind==='withdrawal')$wallet->adjust($userId,-$amount,'withdrawal_hold','hold:'.$uuid,$userId);
            DB::table('cash_requests')->insert(['request_uuid'=>$uuid,'user_id'=>$userId,'kind'=>$kind,'status'=>'pending','amount_cents'=>$amount,'channel'=>$channel,'external_reference'=>$externalReference?:null,'request_note'=>$note,'receipt_path'=>$receiptPath,'created_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$userId,'action'=>'cash_request_submitted','details'=>json_encode(['uuid'=>$uuid,'kind'=>$kind,'amount_cents'=>$amount,'channel'=>$channel,'reserved_immediately'=>$kind==='withdrawal']),'created_at'=>now(),'updated_at'=>now()]);
            return $uuid;
        },3);
    }

    public function process(int $requestId,int $actorId,string $decision,?string $note,WalletService $wallet): void {
        if(!in_array($decision,['approved','rejected'],true))throw new DomainException('Invalid decision');
        DB::transaction(function()use($requestId,$actorId,$decision,$note,$wallet){
            $request=DB::table('cash_requests as c')
                ->join('users as u','u.id','=','c.user_id')
                ->where('c.id',$requestId)
                ->lockForUpdate()
                ->select('c.*','u.role as account_role','u.parent_agent_id','u.agent_level as account_agent_level')
                ->first();
            if(!$request || $request->status!=='pending')throw new DomainException('Request was already processed or does not exist');

            $actor=DB::table('users')->where('id',$actorId)->first(['id','role']);
            if(!$actor || !in_array($actor->role,['admin','agent'],true))throw new DomainException('You are not allowed to process this request');

            // Manual load requests remain administrator-only.
            if($request->kind==='load'){
                if($actor->role!=='admin')throw new DomainException('Only an administrator may process manual deposit requests');
            } else {
                // Player withdrawals and Level 2/3 agent withdrawals are handled only by their direct upline agent.
                $delegatedAgentId=null;
                if($request->account_role==='agent'){
                    $agentLevel=(int)($request->account_agent_level ?? 0);
                    if(!in_array($agentLevel,[1,2,3],true)){
                        throw new DomainException('Only Level 1 to Level 3 agent withdrawals are supported');
                    }
                    if($agentLevel===1){
                        $delegatedAgentId=null;
                    } else {
                        if($request->parent_agent_id===null){
                            throw new DomainException('This agent has no valid direct upline');
                        }
                        $delegatedAgentId=(int)$request->parent_agent_id;
                    }
                } elseif($request->account_role==='player' && $request->parent_agent_id!==null){
                    $delegatedAgentId=(int)$request->parent_agent_id;
                }
                if($delegatedAgentId!==null){
                    if($actor->role!=='agent' || (int)$actor->id!==$delegatedAgentId){
                        throw new DomainException('This withdrawal must be processed by the playerÃƒÆ’Ã‚Â¢ÃƒÂ¢Ã¢â‚¬Å¡Ã‚Â¬ÃƒÂ¢Ã¢â‚¬Å¾Ã‚Â¢s direct agent');
                    }
                } elseif($actor->role!=='admin'){
                    // Direct players and Level 1 agents are handled by the administrator/company.
                    throw new DomainException('This withdrawal must be processed by an administrator');
                }
            }

            if($request->kind==='load' && $decision==='approved'){
                $wallet->adjust((int)$request->user_id,(int)$request->amount_cents,'manual_load','load:'.$request->request_uuid,$actorId);
            }
            if($request->kind==='withdrawal' && $decision==='approved'){
                // The amount was already removed from available balance at request time.
                // Record a zero-delta finalization entry so the wallet ledger shows the approval.
                $wallet->adjust((int)$request->user_id,0,'withdrawal_approved','approve:'.$request->request_uuid,$actorId);
            }
            if($request->kind==='withdrawal' && $decision==='rejected'){
                $wallet->adjust((int)$request->user_id,(int)$request->amount_cents,'withdrawal_refund','refund:'.$request->request_uuid,$actorId);
            }
            DB::table('cash_requests')->where('id',$requestId)->update(['status'=>$decision,'processed_by'=>$actorId,'admin_note'=>$note,'processed_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$actorId,'action'=>'cash_request_'.$decision,'details'=>json_encode(['uuid'=>$request->request_uuid,'kind'=>$request->kind,'user_id'=>$request->user_id,'amount_cents'=>$request->amount_cents,'processor_role'=>$actor->role]),'created_at'=>now(),'updated_at'=>now()]);
        },3);
    }
}
