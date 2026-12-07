<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Services\WalletService;

final class RoundCancellationController {
    public function cancel(Request $request, int $round, WalletService $wallet) {
        abort_unless($request->user()->role==='admin',403);
        $validated=$request->validate(['reason'=>['required','string','min:12','max:500']]);
        DB::transaction(function()use($request,$round,$wallet,$validated){
            $game=DB::table('bingo_rounds')->where('id',$round)->lockForUpdate()->first();
            if(!$game)throw ValidationException::withMessages(['round'=>'Round not found']);
            if($game->state==='settled')throw ValidationException::withMessages(['round'=>'Settled or canceled rounds cannot be canceled again']);
            // Cancel only the current active round. A concurrent settlement waits on this lock.
            if((int)DB::table('bingo_rounds')->max('id')!==$round)throw ValidationException::withMessages(['round'=>'Only the active round can be canceled']);
            $cards=DB::table('bingo_cards')->where('round_id',$round)->orderBy('id')->get(['id','user_id','price_cents']);
            $sides=DB::table('bingo_side_bets')->where('round_id',$round)->orderBy('id')->get(['id','user_id','stake_cents']);
            $cardRefund=0;$sideRefund=0;
            foreach($cards as $card){
                $wallet->adjust((int)$card->user_id,(int)$card->price_cents,'bingo_round_refund','round-refund:'.$round.':card:'.$card->id,(int)$request->user()->id);
                $cardRefund+=(int)$card->price_cents;
            }
            foreach($sides as $side){
                $wallet->adjust((int)$side->user_id,(int)$side->stake_cents,'bingo_round_refund','round-refund:'.$round.':side:'.$side->id,(int)$request->user()->id);
                $sideRefund+=(int)$side->stake_cents;
            }
            if($cardRefund!==(int)$game->stake_cents || $sideRefund!==(int)$game->side_stake_cents)
                throw ValidationException::withMessages(['round'=>'Stake ledger mismatch; cancellation rolled back. Review before retrying.']);
            DB::table('bingo_rounds')->where('id',$round)->update(['state'=>'settled','cancelled_at'=>now(),
                'cancel_reason'=>trim($validated['reason']),'settled_at'=>now(),'updated_at'=>now()]);
            DB::table('audit_events')->insert(['actor_id'=>$request->user()->id,'action'=>'round_canceled_and_refunded',
                'details'=>json_encode(['round_id'=>$round,'reason'=>$validated['reason'],
                    'cards_refund_cents'=>$cardRefund,'side_refund_cents'=>$sideRefund,'cards'=>$cards->count(),
                    'sides'=>$sides->count()],JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
        },3);
        return back()->with('success','Round canceled. Full card and Lucky Ball refunds recorded in wallets.');
    }
}
