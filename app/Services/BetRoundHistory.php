<?php
namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Customer-scoped, read-only round and wallet ledger view. Never infer a refund from a losing bet. */
final class BetRoundHistory
{
    public function load(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'to' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'round' => ['nullable', 'integer', 'min:1'],
        ]);
        if (!empty($filters['from']) && !empty($filters['to']) && $filters['from'] > $filters['to']) {
            throw ValidationException::withMessages(['to' => 'End date must be after start date.']);
        }
        $uid = (int) $request->user()->id;
        $query = DB::table('bingo_rounds as r')->where(function ($q) use ($uid) {
            $q->whereExists(function ($sq) use ($uid) {
                $sq->selectRaw('1')->from('bingo_cards as c')->whereColumn('c.round_id', 'r.id')->where('c.user_id', $uid);
            })->orWhereExists(function ($sq) use ($uid) {
                $sq->selectRaw('1')->from('bingo_side_bets as s')->whereColumn('s.round_id', 'r.id')->where('s.user_id', $uid);
            });
        });
        if (!empty($filters['round'])) $query->where('r.id', (int) $filters['round']);
        if (!empty($filters['from'])) $query->where('r.created_at', '>=', str_replace('T', ' ', $filters['from']).':00');
        if (!empty($filters['to'])) $query->where('r.created_at', '<=', str_replace('T', ' ', $filters['to']).':59');
        $rounds = $query->orderByDesc('r.id')->paginate(10)->withQueryString();
        $ids = $rounds->getCollection()->pluck('id')->all();
        if (!$ids) return ['rounds' => $rounds, 'filters' => $filters];

        $cards = DB::table('bingo_cards as c')
            ->leftJoin('bingo_payouts as p', 'p.card_id', '=', 'c.id')
            ->where('c.user_id', $uid)->whereIn('c.round_id', $ids)
            ->select('c.id','c.round_id','c.price_cents','c.winner','c.bonus_prize_cents','c.rebate_cents',
                'c.created_at','c.winning_pattern','p.amount_cents as payout_cents','p.created_at as payout_at')
            ->orderBy('c.id')->get()->groupBy('round_id');
        $patternWins = DB::table('bingo_pattern_winners')->where('user_id',$uid)
            ->whereIn('round_id',$ids)->orderBy('id')->get()->groupBy('round_id');
        $sides = DB::table('bingo_side_bets')->where('user_id', $uid)->whereIn('round_id', $ids)
            ->orderBy('id')->get()->groupBy('round_id');
        $requests = DB::table('bingo_purchase_requests')->where('user_id', $uid)->whereIn('round_id', $ids)
            ->get(['round_id','request_key']);

        $referenceRound = [];
        foreach ($requests as $purchase) $referenceRound['bet:'.$uid.':'.$purchase->request_key] = (int) $purchase->round_id;
        $refundReferencePrefixes = [];
        foreach ($ids as $id) {
            $referenceRound['side:'.$id.':'.$uid] = (int) $id;
            $refundReferencePrefixes[$id] = ['bingo-refund:'.$id.':', 'round-refund:'.$id.':'];
            foreach (DB::table('bingo_pattern_bonus_wins')->where('round_id',$id)->where('user_id',$uid)
                ->get(['wallet_reference']) as $bonus) {
                $referenceRound[$bonus->wallet_reference]=(int)$id;
            }
            foreach ($cards->get($id, collect()) as $card) {
                $referenceRound['payout:'.$card->id] = (int) $id;
                $referenceRound['bonus:'.$id.':'.$card->id] = (int) $id;
            }
            foreach ($sides->get($id, collect()) as $side) $referenceRound['sidewin:'.$side->id] = (int) $id;
        }
        $transactions = collect();
        if ($referenceRound) {
            $transactions = DB::table('wallet_entries as e')->join('wallets as w', 'w.id', '=', 'e.wallet_id')
                ->where('w.user_id', $uid)->whereIn('e.reference', array_keys($referenceRound))
                ->select('e.id','e.kind','e.reference','e.delta_cents','e.balance_after_cents','e.created_at')
                ->get();
        }
        // Only explicit game refund credits in the player's actual wallet ledger are refunds.
        // withdrawal_refund is unrelated to a Bingo bet and must never be counted here.
        $gameRefunds = DB::table('wallet_entries as e')->join('wallets as w','w.id','=','e.wallet_id')
            ->where('w.user_id', $uid)->where('e.delta_cents','>',0)
            ->whereIn('e.kind',['bingo_bet_refund','bingo_side_refund','bingo_round_refund'])
            ->where(function ($q) use ($refundReferencePrefixes) {
                foreach ($refundReferencePrefixes as $prefixes) {
                    foreach ($prefixes as $prefix) $q->orWhere('e.reference','like',$prefix.'%');
                }
            })
            ->select('e.id','e.kind','e.reference','e.delta_cents','e.balance_after_cents','e.created_at')->get();

        $ledger = [];
        foreach ($transactions as $entry) {
            $rid = $referenceRound[$entry->reference];
            $ledger[$rid][] = $entry;
        }
        foreach ($gameRefunds as $entry) {
            foreach ($refundReferencePrefixes as $rid => $prefixes) {
                if (str_starts_with($entry->reference, $prefixes[0]) || str_starts_with($entry->reference, $prefixes[1])) {
                    $ledger[$rid][] = $entry;
                    break;
                }
            }
        }

        foreach ($rounds as $round) {
            $round->cards = $cards->get($round->id, collect());
            $round->patternWins = $patternWins->get($round->id, collect());
            $round->sides = $sides->get($round->id, collect());
            $round->ledger = collect($ledger[$round->id] ?? [])->sortBy('id')->values();
            $round->card_stake_cents = (int) $round->cards->sum('price_cents');
            $round->side_stake_cents_player = (int) $round->sides->sum('stake_cents');
            $round->win_cents_player = (int) $round->cards->sum(fn($c) => (int) ($c->payout_cents ?? 0))
                + (int) $round->sides->sum('payout_cents');
            $round->bonus_cents_player = (int) $round->cards->sum('bonus_prize_cents');
            $round->rebate_cents_player = (int) $round->cards->sum('rebate_cents');
            $round->refund_cents_player = (int) $round->ledger->filter(
                fn($e) => in_array($e->kind,['bingo_bet_refund','bingo_side_refund','bingo_round_refund'],true)
            )->sum('delta_cents');
            $round->net_cents_player = $round->win_cents_player + $round->bonus_cents_player
                + $round->rebate_cents_player + $round->refund_cents_player
                - $round->card_stake_cents - $round->side_stake_cents_player;
        }
        return ['rounds' => $rounds, 'filters' => $filters];
    }
}
