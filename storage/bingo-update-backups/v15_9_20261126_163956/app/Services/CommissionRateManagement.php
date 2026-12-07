<?php
namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class CommissionRateManagement
{
    /** Admin sets direct L1 only. L1 sets own L2; L2 sets own L3. All edits are locked/audited. */
    public function update(int $actorId, int $targetId, int $rateUnits, int|bool $childCapUnits, ?int $legacyCapBp = null): void
    {
        // Backward compatibility with historical 2dp service calls while all UI/API edits use 4dp units.
        if (is_bool($childCapUnits)) {
            if ($legacyCapBp === null) throw new DomainException('Missing legacy child maximum.');
            $rateUnits = $childCapUnits ? $rateUnits * 100 : 0;
            $childCapUnits = $legacyCapBp * 100;
        }
        foreach ([$rateUnits, $childCapUnits] as $units) {
            if ($units < 0 || $units > CommissionFourDecimal::FULL) throw new DomainException('Commission percentage out of range.');
        }
        DB::transaction(function () use ($actorId, $targetId, $rateUnits, $childCapUnits) {
            $users = DB::table('users')->whereIn('id', [$actorId, $targetId])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $actor = $users->get($actorId); $target = $users->get($targetId);
            if (!$actor || !$target || !$actor->is_active || $target->role !== 'agent' || !$target->is_active) {
                throw new DomainException('Invalid or inactive agent account.');
            }
            $settings = app(\App\Services\BingoV15\GameSettingsRepository::class)->current()['settings'];
            $budgetUnits = (int)$settings['allocation']['agent_pool_bp'] * 100;
            $parentMarginUnits = (int)$settings['commission']['minimum_parent_margin_bp'] * 100;
            $companyCapUnits = min($budgetUnits, (int)$settings['commission']['level1_max_bp'] * 100);
            if ($actor->role === 'admin') {
                if ((int)$target->agent_level !== 1 || $target->parent_agent_id !== null) {
                    throw new DomainException('Admin can set commission rates only for direct Level 1 agents.');
                }
                $limit = $companyCapUnits;
            } elseif ($actor->role === 'agent') {
                if (!in_array((int)$actor->agent_level, [1, 2], true)
                    || (int)$target->parent_agent_id !== $actorId
                    || (int)$target->agent_level !== (int)$actor->agent_level + 1) {
                    throw new DomainException('Commission settings require your own direct downline agent.');
                }
                $parent = DB::table('commission_rates')->where('agent_id', $actorId)->lockForUpdate()->first();
                if (!$parent || !$parent->enabled || CommissionFourDecimal::unitsFromRate($parent) === 0) {
                    throw new DomainException('Your upline must assign a positive commission share first.');
                }
                $parentRate = CommissionFourDecimal::unitsFromRate($parent);
                $limit = min($companyCapUnits,
                    (int)($parent->max_child_rate_units ?? ($parent->max_child_rate_bp * 100)),
                    max(0, $parentRate - $parentMarginUnits));
            } else {
                throw new DomainException('Not authorized to set agent commissions.');
            }
            if ($rateUnits > $limit || $childCapUnits > $limit) {
                throw new DomainException('Your maximum is '.CommissionFourDecimal::format($limit).'%.');
            }
            $maximumChild=(int)$target->agent_level===3?0:max(0,$rateUnits-$parentMarginUnits);
            if($childCapUnits>$maximumChild)throw new DomainException('Child cap must leave the configured minimum margin for its parent.');
            // An agent's existing grants cannot exceed its new child cap.
            $children = DB::table('commission_rates as r')->join('users as u','u.id','=','r.agent_id')
                ->where('u.parent_agent_id', $targetId)->lockForUpdate()
                ->get(['r.rate_units','r.max_child_rate_units']);
            foreach ($children as $child) {
                if ((int)$child->rate_units > $childCapUnits || (int)$child->max_child_rate_units > $childCapUnits) {
                    throw new DomainException('Reduce existing direct downline rates/caps before lowering this cap.');
                }
            }
            $before=DB::table('commission_rates')->where('agent_id',$targetId)->first();
            // Legacy bp columns remain as non-authoritative compatibility values. The 4dp units are authoritative.
            $values = [
                'rate_units' => $rateUnits,
                'max_child_rate_units' => $childCapUnits,
                'rate_bp' => intdiv($rateUnits + 50, 100),
                'max_child_rate_bp' => intdiv($childCapUnits + 50, 100),
                'enabled' => $rateUnits > 0,
                'set_by' => $actorId,
                'updated_at' => now(),
            ];
            if (DB::table('commission_rates')->where('agent_id',$targetId)->exists()) {
                DB::table('commission_rates')->where('agent_id',$targetId)->update($values);
            } else {
                DB::table('commission_rates')->insert(['agent_id'=>$targetId,'created_at'=>now()] + $values);
            }
            DB::table('audit_events')->insert([
                'actor_id' => $actorId, 'action' => 'commission_four_decimal_updated',
                'details' => json_encode([
                    'agent_id' => $targetId,
                    'old_rate_percent'=>isset($before->rate_units)?CommissionFourDecimal::format((int)$before->rate_units):null,
                    'old_child_cap_percent'=>isset($before->max_child_rate_units)?CommissionFourDecimal::format((int)$before->max_child_rate_units):null,
                    'rate_percent' => CommissionFourDecimal::format($rateUnits),
                    'max_child_percent' => CommissionFourDecimal::format($childCapUnits),
                    'applies_to' => 'future_card_purchases_only',
                ], JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);
    }
}
