<?php
namespace App\Services;

use DomainException;
use Illuminate\Support\Facades\DB;

final class CommissionRateManagement {
    public function update(int $actorId, int $targetId, int $rateBp, bool $enabled, int $childCapBp): void {
        if($rateBp<0||$rateBp>10000||$childCapBp<0||$childCapBp>10000) throw new DomainException('Rate or maximum is outside 0–100%.');
        DB::transaction(function() use($actorId,$targetId,$rateBp,$enabled,$childCapBp) {
            $actor=DB::table('users')->where('id',$actorId)->lockForUpdate()->first();
            $target=DB::table('users')->where('id',$targetId)->lockForUpdate()->first();
            if(!$actor||!$target||!$actor->is_active||$target->role!=='agent') throw new DomainException('Invalid agent account.');
            if($actor->role==='admin') {
                if((int)$target->agent_level!==1 || $target->parent_agent_id!==null) throw new DomainException('Company can edit only Level 1 agents.');
                $limit=10000;
            } elseif($actor->role==='agent') {
                if((int)$target->parent_agent_id!==$actorId || (int)$target->agent_level!==(int)$actor->agent_level+1) throw new DomainException('Only your direct downline rate can be edited.');
                $parent=DB::table('commission_rates')->where('agent_id',$actorId)->lockForUpdate()->first();
                if(!$parent||!$parent->enabled) throw new DomainException('Your own commission must be enabled to allocate downline shares.');
                $limit=(int)$parent->max_child_rate_bp;
            } else throw new DomainException('Not authorized to manage commissions.');
            if($rateBp>$limit||$childCapBp>$limit) throw new DomainException('Rate and child limit cannot exceed your assigned maximum: '.number_format($limit/100,2).'%.');
            $maxExisting=(int)(DB::table('commission_rates as r')->join('users as u','u.id','=','r.agent_id')
                ->where('u.parent_agent_id',$targetId)->max('r.rate_bp')??0);
            $maxGranted=(int)(DB::table('commission_rates as r')->join('users as u','u.id','=','r.agent_id')
                ->where('u.parent_agent_id',$targetId)->max('r.max_child_rate_bp')??0);
            if($childCapBp < max($maxExisting,$maxGranted)) throw new DomainException('Lower existing direct-downline rates/limits before reducing this maximum.');
            DB::table('commission_rates')->updateOrInsert(['agent_id'=>$targetId], [
                'rate_bp'=>$rateBp,'enabled'=>$enabled,'max_child_rate_bp'=>$childCapBp,
                'set_by'=>$actorId,'updated_at'=>now(), 'created_at'=>now()
            ]);
            DB::table('audit_events')->insert(['actor_id'=>$actorId,'action'=>'commission_controls_updated','details'=>json_encode([
                'agent_id'=>$targetId,'rate_bp'=>$rateBp,'enabled'=>$enabled,'max_child_rate_bp'=>$childCapBp
            ],JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
        },3);
    }
}
