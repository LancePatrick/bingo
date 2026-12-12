<?php
namespace App\Services;

require_once __DIR__.'/CommissionFourDecimal.php';

use DomainException;
use Illuminate\Support\Facades\DB;

final class AgentCommissionService
{
    /** Same parent-pool cascade as sample-platform, extended to Level 3; 4dp rate units. */
    public static function cascade(int $poolCents, array $agents): array
    {
        if ($poolCents < 0 || count($agents) > 3) throw new DomainException('Invalid commission pool or agent chain.');
        $previous = $poolCents; $allocations = [];
        foreach (array_values($agents) as $i => $agent) {
            $units = array_key_exists('rate_units', $agent)
                ? (int)$agent['rate_units'] : ((int)($agent['rate_bp'] ?? -1) * 100);
            if ($units < 0 || $units > CommissionFourDecimal::FULL || (int)($agent['level'] ?? 0) !== $i + 1) {
                throw new DomainException('Invalid agent level or frozen commission percentage.');
            }
            $allocated = CommissionFourDecimal::share($previous, $units);
            $allocations[] = [
                'agent_id' => (int)$agent['agent_id'], 'level' => $i + 1,
                'pool_cents' => $allocated, 'received_cents' => 0,
                'rate_units' => $units, 'rate_bp' => intdiv($units + 50, 100),
            ];
            $previous = $allocated;
        }
        foreach ($allocations as $i => &$item) {
            $item['received_cents'] = $item['pool_cents'] - ($allocations[$i + 1]['pool_cents'] ?? 0);
        }
        unset($item);
        $first = $allocations[0]['pool_cents'] ?? 0;
        return ['owner_cents' => $poolCents - $first, 'agent_cents' => $first, 'agents' => $allocations];
    }


    /** For v3, stored rates are absolute percentages of the bet, not percentages of the parent pool. */
    public static function cascadeGross(int $poolCents,array $agents,int $budgetUnits): array {
        if($budgetUnits<0||$budgetUnits>CommissionFourDecimal::FULL)throw new DomainException('Invalid commission budget');
        if(!$agents||$budgetUnits===0)return ['owner_cents'=>$poolCents,'agent_cents'=>0,'agents'=>[]];
        $gross=[];$prev=PHP_INT_MAX;
        foreach(array_values($agents) as $i=>$agent){
            $rate=(int)($agent['rate_units']??((int)$agent['rate_bp']*100));
            if($rate<0||$rate>$budgetUnits||$rate>$prev||(int)$agent['level']!==$i+1)throw new DomainException('Invalid gross agent rates');
            if($i>0&&$prev-$rate<10000)throw new DomainException('Parent must retain at least one percent');
            $gross[]=intdiv($poolCents*$rate,$budgetUnits);
            $prev=$rate;
        }
        $out=[];
        foreach($agents as $i=>$agent){
            $rate=(int)($agent['rate_units']??((int)$agent['rate_bp']*100));
            $next=(int)($agents[$i+1]['rate_units']??(isset($agents[$i+1]['rate_bp'])?(int)$agents[$i+1]['rate_bp']*100:0));
            $out[]=['agent_id'=>(int)$agent['agent_id'],'level'=>$i+1,'pool_cents'=>$gross[$i],
                'received_cents'=>$gross[$i]-($gross[$i+1]??0),'rate_units'=>$rate,'effective_rate_units'=>$rate-$next,'rate_bp'=>intdiv($rate+50,100)];
        }
        return ['owner_cents'=>$poolCents-$gross[0],'agent_cents'=>$gross[0],'agents'=>$out];
    }

    /** Called INSIDE purchase transaction to preserve a frozen, hierarchy-consistent snapshot. */
    public function snapshot(int $userId): array
    {
        $player = DB::table('users')->where('id',$userId)->first();
        if (!$player || $player->role !== 'player') throw new DomainException('Player account not found.');
        $ids = []; $seen = []; $id = $player->parent_agent_id;
        while ($id !== null) {
            if (isset($seen[$id]) || count($ids) >= 3) throw new DomainException('Invalid agent ancestry.');
            $seen[$id] = true; $agent = DB::table('users')->where('id',$id)->first(['id','parent_agent_id','role','agent_level','is_active']);
            if (!$agent || $agent->role !== 'agent' || !$agent->is_active) throw new DomainException('Inactive or invalid agent ancestry.');
            $ids[] = (int)$id; $id = $agent->parent_agent_id;
        }
        if (!$ids) return []; // Company-direct player: all unused commission budget is retained by company.
        $locked = DB::table('users')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $rates = DB::table('commission_rates')->whereIn('agent_id',$ids)->orderBy('agent_id')->lockForUpdate()->get()->keyBy('agent_id');
        $chain = array_reverse($ids); $out = [];
        foreach ($chain as $i => $agentId) {
            $agent = $locked->get($agentId);
            if (!$agent || $agent->role !== 'agent' || !$agent->is_active || (int)$agent->agent_level !== $i+1
                || ($i > 0 && (int)$agent->parent_agent_id !== $chain[$i-1])
                || ($i === 0 && $agent->parent_agent_id !== null)) {
                throw new DomainException('Agent hierarchy changed during purchase.');
            }
            $rate = $rates->get($agentId);
            $units = ($rate && $rate->enabled) ? CommissionFourDecimal::unitsFromRate($rate) : 0;
            if ($i > 0) {
                $parent = $rates->get($chain[$i-1]);
                $settings=app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings'];
                $marginUnits=(int)$settings['commission']['minimum_parent_margin_bp']*100;
                $max=max(0,CommissionFourDecimal::unitsFromRate($parent)-$marginUnits);
                if ($units > $max) throw new DomainException('Downline rate exceeds its parent allocation limit.');
            }
            $out[] = ['agent_id' => (int)$agentId, 'level' => $i+1, 'rate_units' => $units, 'rate_bp' => intdiv($units+50,100)];
        }
        return $out;
    }

    /** One traceable settlement entry per card per recipient, never grouped under an unrelated card. */
    public function distributeRound(int $roundId, int $commissionPoolBasisPoints, WalletService $wallet,int $version=2): int
    {
        if ($commissionPoolBasisPoints < 0 || $commissionPoolBasisPoints > 10000) throw new DomainException('Invalid pool budget.');
        $cards = DB::table('bingo_cards')->where('round_id',$roundId)->orderBy('id')->get(['id','price_cents','commission_context']);
        $agentTotal = 0;
        // Cumulative rounding budgets commissions once per round; independent per-card
        // rounding would otherwise overpay the commission budget on many small ₱1 cards.
        $cumulativeStake = 0;
        $cumulativePool = 0;
        foreach ($cards as $card) {
            $chain = json_decode((string)($card->commission_context ?: '[]'), true, 512, JSON_THROW_ON_ERROR);
            if (!is_array($chain)) throw new DomainException('Invalid commission snapshot.');
            $cumulativeStake += (int)$card->price_cents;
            $nextPool = intdiv($cumulativeStake * $commissionPoolBasisPoints, 10000); // Matches Bingo round's floor-budget convention.
            $pool = $nextPool - $cumulativePool;
            $cumulativePool = $nextPool;
            $distribution = $version===3 ? self::cascadeGross($pool,$chain,$commissionPoolBasisPoints*100) : self::cascade($pool,$chain);
            foreach ($distribution['agents'] as $item) {
                if ($item['received_cents'] <= 0) continue;
                $reference = 'commission:'.$roundId.':'.$card->id.':'.$item['agent_id'];
                if (DB::table('agent_commissions')->where('reference',$reference)->exists()) continue;
                app(\App\Services\AgentCommissionBalanceService::class)->accrue($item['agent_id'], $item['received_cents'], $reference);
                DB::table('agent_commissions')->insert([
                    'round_id'=>$roundId,'card_id'=>$card->id,'agent_id'=>$item['agent_id'],
                    'level'=>$item['level'],'amount_cents'=>$item['received_cents'],
                    'basis_stake_cents'=>$card->price_cents,'basis_cards'=>1,
                    'effective_rate_units'=>$version===3?$item['effective_rate_units']:null,
                    'reference'=>$reference,'created_at'=>now(),'updated_at'=>now(),
                ]);
                $agentTotal += $item['received_cents'];
            }
        }
        return $agentTotal;
    }
}
