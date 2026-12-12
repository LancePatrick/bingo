<?php
namespace App\Http\Controllers;
use App\Services\BingoEngine;
use App\Services\WalletService;
use App\Services\AgentCommissionService;
use App\Services\BingoSettings;
use App\Services\BingoPresence;
use App\Services\BingoWinnerFeed;
use App\Services\BingoVirtualParticipants;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use DomainException;
class GameController {
    public function home(Request $request,BingoEngine $engine) {
        if($request->user()->must_change_password)return view('change-password');
        if($request->user()->role==='player'){$engine->current();return view('game', ['initialWalletCents'=>app(WalletService::class)->balance((int)$request->user()->id)]);}
        return redirect('/dashboard');
    }
    public function preview(Request $request, BingoEngine $engine) {
        abort_unless($request->user()->role === 'admin', 403);
        $engine->current();
        return view('game', ['initialWalletCents'=>0]);
    }
    public function state(Request $request,BingoEngine $engine,WalletService $wallet,BingoSettings $settings) {
        abort_unless(in_array($request->user()->role, ['admin', 'player'], true), 403);
        try {
        $round=$engine->current();
        if($request->user()->role==='player') app(BingoPresence::class)->ping((int)$request->user()->id);
        // Virtual accounts are not simulated or included in real player numbers.
        $draws=DB::table('bingo_draws')->where('round_id',$round->id)->orderBy('sequence')->pluck('number')->map(fn($n)=>(int)$n)->all();
        $cards=$request->user()->role==='player'?DB::table('bingo_cards')->where('round_id',$round->id)->where('user_id',$request->user()->id)->orderBy('id')->get(['id','numbers','winner','winning_pattern','bonus_prize_cents','star_index'])->map(fn($c)=>['star_index'=>$c->star_index===null?null:(int)$c->star_index,'id'=>$c->id,'numbers'=>json_decode($c->numbers,true),'winner'=>(bool)$c->winner,'pattern'=>$c->winning_pattern,'bonus_prize_cents'=>(int)$c->bonus_prize_cents])->all():[];
        if ($round->pattern==='all' && $cards) {
            $awards=DB::table('bingo_pattern_winners')->where('round_id',$round->id)
                ->where('user_id',$request->user()->id)->get(['card_id','pattern','amount_cents'])
                ->groupBy('card_id');
            $cards=array_map(static function(array $card) use($awards,$round){
                $card['wins']=$round->state==='settled' ? ($awards->get($card['id'],collect())->map(fn($w)=>['pattern'=>$w->pattern,'amount_cents'=>(int)$w->amount_cents])->all()) : [];
                return $card;
            },$cards);
        }
        $patternPools=(int)($round->payout_rule_version??1)===3
            ? array_map(static fn($pattern,$cents)=>['pattern'=>$pattern,'prize_cents'=>(int)$cents],
                array_keys(\App\Services\BingoV15\BingoV15Live::prizes($round)),
                array_values(\App\Services\BingoV15\BingoV15Live::prizes($round)))
            : ($round->pattern==='all' && (int)($round->payout_rule_version??1)===2 ? ($request->user()->role==='admin'
            ? \App\Services\BingoPatternPrizes::preview($round)
            : \App\Services\BingoPatternPrizes::prizeSchedule()) : []);
        $side=null; // Retired feature; past entries remain in accounting history.

        // The active round and the latest settled result are different rounds.
        // Build a separate settled-round bot feed so the final result modal can
        // show the same stable family bots even after the next round has started.
        $latestResult=app(BingoWinnerFeed::class)->latest();
        $latestBotWinners=[];
        $latestPatternMaxWinners=[];
        if(config('bingo.demo_winners_enabled')===true && is_array($latestResult) && !empty($latestResult['round_id'])) {
            $latestRound=DB::table('bingo_rounds')->where('id',(int)$latestResult['round_id'])->first();
            if($latestRound && (int)($latestRound->payout_rule_version??1)===3) {
                $latestBotWinners=app(\App\Services\FamilyBotWinnerCatalog::class)->forRound($latestRound);
                $latestPatternMaxWinners=(array)(\App\Services\BingoV15\BingoV15Live::snapshot($latestRound)['pattern_max_winners']??[]);
            }
        }

        return response()->json(['round'=>['id'=>$round->id,'state'=>$round->state,'canceled'=>$round->cancelled_at!==null,'mode'=>$round->mode,'pattern'=>$round->pattern,'payout_rule_version'=>(int)($round->payout_rule_version??1),'betting_ends_at'=>$round->betting_ends_at,'next_draw_at'=>$round->next_draw_at,'ball_count'=>$round->ball_count,'stake_cents'=>$round->stake_cents,'side_stake_cents'=>$round->side_stake_cents,'winning_cards'=>$round->winning_cards,'payout_cents'=>$round->payout_cents,'side_payout_cents'=>$round->side_payout_cents,'commission_cents'=>$round->commission_cents,'rebate_cents'=>$round->rebate_cents,'minimum_pool_stake_cents'=>$round->minimum_pool_stake_cents,'low_pool_rebate_bp'=>$round->low_pool_rebate_bp,'low_pool_bonus_bp'=>$round->low_pool_bonus_bp,'low_pool_bonus_prize_cents'=>$round->low_pool_bonus_prize_cents,'bonus_payout_cents'=>$round->bonus_payout_cents,'draw_seconds'=>$round->draw_seconds,'checkered_last_eligible_ball'=>(int)(((int)($round->payout_rule_version??1)===3)?\App\Services\BingoV15\BingoV15Live::snapshot($round)['checkered_last_eligible_ball']:47)], 'draws'=>$draws,'pattern_pools'=>$patternPools,'cards'=>$cards,'side_bet'=>$side?['selected_number'=>(int)$side->selected_number,'payout_cents'=>(int)$side->payout_cents]:null,'betting_enabled'=>config('bingo.accept_bets')===true && $request->user()->role==='player','betting_unavailable_reason'=>config('bingo.accept_bets')!==true?'Card purchases are disabled by server configuration. Ask the administrator to check APP_ENV and BINGO_ACCEPT_BETS.':($request->user()->role!=='player'?'Admin preview only. Agents cannot enter the game.':null),'wallet_cents'=>$request->user()->role === 'admin' ? 0 : $wallet->balance($request->user()->id),
            'pattern_winners'=>app(BingoWinnerFeed::class)->current((int)$round->id,(int)($round->payout_rule_version??1)),
            'pattern_masks'=>(int)($round->payout_rule_version??1)===3?\App\Services\BingoV15\BingoV15Live::masks((int)$round->id,$round):[],
            'pattern_max_winners'=>(int)($round->payout_rule_version??1)===3?\App\Services\BingoV15\BingoV15Live::snapshot($round)['pattern_max_winners']:[],
            'bonus_reserve_cents'=>$request->user()->role==='admin' ? (int)(DB::table('bingo_bonus_reserves')->where('id',1)->value('balance_cents')??0) : 0,
            'price_cents'=>$round->card_price_cents,'side_price_cents'=>$round->side_price_cents,'server_time'=>now()->toIso8601String(),
            'real_online_players'=>app(BingoPresence::class)->online(),
            'virtual_participants'=>0,
            'virtual_names'=>[],
            'includes_virtual_participants'=>false,
            // Public-family bots are presentation-only. Their appearance follows the same
            // configured pool-funded probability curve, while real player settlement remains authoritative.
            'bot_winners'=>config('bingo.demo_winners_enabled')===true
                ? app(\App\Services\FamilyBotWinnerCatalog::class)->forRound($round) : [],
            'admin_preview_winners'=>$request->user()->role==='admin' && app()->environment('local','testing')
                ? \App\Services\DemoWinnerCatalog::forAllPatterns((int)$round->id) : [],
            'latest_bot_winners'=>$latestBotWinners,
            'latest_pattern_max_winners'=>$latestPatternMaxWinners,
            'latest_result'=>$latestResult])->header('Cache-Control','no-store, private');
        } catch (\Throwable $exception) {
            \Illuminate\Support\Facades\Log::error('Bingo game state unavailable', ['exception' => $exception]);
            return response()->json([
                'message' => 'The game state could not be loaded. Please contact the administrator to run php artisan bingo:doctor.',
                'error_code' => 'BINGO_STATE_UNAVAILABLE',
            ], 503)->header('Cache-Control', 'no-store, private');
        }
    }
    public function buy(Request $request,BingoEngine $engine,WalletService $wallet,AgentCommissionService $commissions) {
        abort_unless($request->user()->role==='player',403);
        $data=$request->validate(['quantity'=>'required|integer|min:1|max:40','request_key'=>'required|string|regex:/^[A-Za-z0-9_-]{12,64}$/']);
        try{$cards=$engine->buy($request->user()->id,(int)$data['quantity'],$data['request_key'],$wallet,$commissions);return response()->json(['cards'=>$cards]);}
        catch(DomainException $e){throw ValidationException::withMessages(['quantity'=>$e->getMessage()]);}
    }
    public function sideBet(Request $request,BingoEngine $engine,WalletService $wallet) {
        abort_unless($request->user()->role==='player',403);
        $data=$request->validate(['number'=>'required|integer|min:1|max:75']);
        try{$engine->sideBet($request->user()->id,(int)$data['number'],$wallet);return response()->json(['message'=>'Retired side bet cannot be purchased'],410);}
        catch(DomainException $e){throw ValidationException::withMessages(['number'=>$e->getMessage()]);}
    }
    public function history(Request $request, \App\Services\BetRoundHistory $history) {
        abort_unless($request->user()->role === 'player', 403);
        return view('history', $history->load($request));
    }
}
