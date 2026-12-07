<?php
namespace App\Services;

use App\Services\BingoV15\BingoV15Live;
use Illuminate\Support\Facades\DB;

/** Read-only and v15-only: never rewrites historical bets or commission snapshots. */
final class CompanyChannelReport
{
    public static function isDirect(string|null $snapshot): bool
    {
        $chain = json_decode($snapshot ?: '[]', true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($chain)) throw new \DomainException('Invalid frozen commission snapshot');
        return count($chain) === 0;
    }

    public static function split(int $directStakeCents, int $referredStakeCents, int $companyShareCents,
        int $companyBasisPoints, int $agentBasisPoints): array
    {
        foreach ([$directStakeCents, $referredStakeCents, $companyShareCents] as $amount) {
            if ($amount < 0) throw new \DomainException('Negative monetary amount');
        }
        if ($companyBasisPoints < 0 || $agentBasisPoints < 0 || $companyBasisPoints + $agentBasisPoints > 10000) {
            throw new \DomainException('Invalid company/agent allocation');
        }
        // Company-direct: 10% base + the 10% otherwise reserved for agents.
        // Referred: 10% base; any unallocated agent share is retained separately.
        // Work only in integer centavos to avoid cross-channel floating-point drift.
        $directCompany = intdiv($directStakeCents * ($companyBasisPoints + $agentBasisPoints), 10000);
        $directCompany = min($directCompany, $companyShareCents);
        $referredCompany = $companyShareCents - $directCompany;
        $referredBase = min($referredCompany, intdiv($referredStakeCents * $companyBasisPoints, 10000));
        return [
            'direct_stakes_cents' => $directStakeCents,
            'referred_stakes_cents' => $referredStakeCents,
            'direct_company_cents' => $directCompany,
            'referred_company_cents' => $referredCompany,
            'referred_base_company_cents' => $referredBase,
            'referred_unused_agent_budget_cents' => $referredCompany - $referredBase,
            'company_total_cents' => $companyShareCents,
            'reconciles' => $directCompany + $referredCompany === $companyShareCents,
        ];
    }

    public function totals($filteredRounds): array
    {
        // Only v15 settled rounds; old v14 percentages are not relabeled retroactively.
        $rounds = (clone $filteredRounds)->where('r.payout_rule_version', 3)
            ->get(['r.id','r.stake_cents','r.side_stake_cents','r.commission_cents',
                'r.payout_cents','r.bonus_contribution_cents','r.bonus_payout_cents',
                'r.payout_rule_version','r.v15_settings_json']);
        $stakeByRound = [];
        foreach ($rounds as $round) $stakeByRound[(int)$round->id] = ['direct'=>0,'referred'=>0,'cards'=>0];
        if ($stakeByRound) {
            DB::table('bingo_cards')->whereIn('round_id', array_keys($stakeByRound))
                ->orderBy('id')->chunkById(3000, function ($cards) use (&$stakeByRound) {
                    foreach ($cards as $card) {
                        $id=(int)$card->round_id;
                        $group=self::isDirect($card->commission_context) ? 'direct' : 'referred';
                        $stakeByRound[$id][$group]+=(int)$card->price_cents;
                        $stakeByRound[$id]['cards']++;
                    }
                });
        }
        $total=[
            'v15_round_count'=>0,'direct_stakes_cents'=>0,'referred_stakes_cents'=>0,
            'direct_company_cents'=>0,'referred_company_cents'=>0,
            'referred_base_company_cents'=>0,'referred_unused_agent_budget_cents'=>0,
            'company_total_cents'=>0,'agent_paid_cents'=>0,
            'unmatched_stakes_cents'=>0,'reconciles'=>true,
        ];
        foreach ($rounds as $round) {
            $roundId=(int)$round->id;
            $direct=$stakeByRound[$roundId]['direct'];$referred=$stakeByRound[$roundId]['referred'];
            $settings=BingoV15Live::snapshot($round);
            $companyBp=(int)$settings['allocation']['company_bp'];
            $agentBp=(int)$settings['allocation']['agent_pool_bp'];
            $companyShare=CompanyEarnings::round($round)['company_share_cents'];
            $part=self::split($direct,$referred,$companyShare,$companyBp,$agentBp);
            $total['v15_round_count']++;
            $total['agent_paid_cents']+=(int)$round->commission_cents;
            foreach ($part as $key=>$value) if ($key!=='reconciles') $total[$key]+=$value;
            $difference=(int)$round->stake_cents-$direct-$referred;
            $total['unmatched_stakes_cents']+=$difference;
            $total['reconciles'] = $total['reconciles'] && $part['reconciles'] && $difference===0;
        }
        return $total;
    }
}
