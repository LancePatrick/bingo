<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use DomainException;
class WalletService {
 public function adjust(int $userId,int $delta,string $kind,string $reference,?int $actorId=null):int {
  return DB::transaction(function()use($userId,$delta,$kind,$reference,$actorId){
   $prior=DB::table('wallet_entries')->where('reference',$reference)->first();if($prior){if((int)$prior->delta_cents!==$delta||$prior->kind!==$kind||(int)$prior->actor_id!==(int)$actorId)throw new DomainException('Idempotency reference already used for a different transaction');$owned=DB::table('wallets')->where('id',$prior->wallet_id)->value('user_id');if((int)$owned!==$userId)throw new DomainException('Idempotency reference belongs to a different wallet');return (int)$prior->balance_after_cents;}
   DB::table('wallets')->insertOrIgnore(['user_id'=>$userId,'balance_cents'=>0,'created_at'=>now(),'updated_at'=>now()]);
   $wallet=DB::table('wallets')->where('user_id',$userId)->lockForUpdate()->first();
   $next=(int)$wallet->balance_cents+$delta;if($next<0)throw new DomainException('Insufficient wallet balance');
   DB::table('wallets')->where('id',$wallet->id)->update(['balance_cents'=>$next,'updated_at'=>now()]);
   DB::table('wallet_entries')->insert(['wallet_id'=>$wallet->id,'delta_cents'=>$delta,'balance_after_cents'=>$next,'kind'=>$kind,'reference'=>$reference,'actor_id'=>$actorId,'created_at'=>now(),'updated_at'=>now()]);return $next;
  },3);
 }
 public function balance(int $userId):int{return (int)(DB::table('wallets')->where('user_id',$userId)->value('balance_cents')??0);}
}
