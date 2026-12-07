<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use DomainException;
final class AgentCommissionService {
    public static function cascade(int $pool, array $agents): array {
        if($pool<0 || count($agents)>3)throw new DomainException('Invalid commission pool or chain');
        $previous=$pool;$allocations=[];
        foreach($agents as $i=>$agent){
            $rate=(int)($agent['rate_bp']??-1);
            if($rate<0||$rate>10000)throw new DomainException('Invalid commission rate');
            if((int)($agent['level']??0)!==$i+1)throw new DomainException('Agent chain must be ordered from L1 to L3');
            $allocated=intdiv($previous*$rate,10000);
            $allocations[]=['agent_id'=>(int)$agent['agent_id'],'level'=>$i+1,'pool_cents'=>$allocated,'received_cents'=>0,'rate_bp'=>$rate];
            $previous=$allocated;
        }
        foreach($allocations as $i=>&$item){$item['received_cents']=$item['pool_cents']-($allocations[$i+1]['pool_cents']??0);}unset($item);
        return ['owner_cents'=>$pool-($allocations[0]['pool_cents']??0),'agents'=>$allocations,'agent_cents'=>($allocations[0]['pool_cents']??0)];
    }
    /** Freeze a complete L1-L3 snapshot inside the purchase transaction. */
    public function snapshot(int $userId): array {
        $player=DB::table('users')->where('id',$userId)->first();
        if(!$player || $player->role!=='player') throw new DomainException('Player not found');
        $ids=[];$visited=[];$id=$player->parent_agent_id;
        while($id!==null){
            if(isset($visited[$id]) || count($ids)>=3) throw new DomainException('Invalid referral hierarchy');
            $visited[$id]=true;
            $agent=DB::table('users')->where('id',$id)->first(['id','parent_agent_id','role','agent_level']);
            if(!$agent||$agent->role!=='agent') throw new DomainException('Invalid agent ancestry');
            $ids[]=(int)$id;
            $id=$agent->parent_agent_id;
        }
        if(!$ids)return []; // A company-direct player pays no agent commission.
        // All rate edits lock these same rows; a new bet sees either the old or new full configuration.
        $locked=DB::table('users')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $snapshot=[];$next=(int)$player->parent_agent_id;
        foreach($ids as $id){
            $agent=$locked->get($id);
            if(!$agent||$agent->role!=='agent'||(int)$agent->id!==$next) throw new DomainException('Agent hierarchy changed during purchase');
            $snapshot[]=$agent;
            $next=$agent->parent_agent_id===null?0:(int)$agent->parent_agent_id;
        }
        $rates=DB::table('commission_rates')->whereIn('agent_id',$ids)->orderBy('agent_id')->lockForUpdate()->get()->keyBy('agent_id');
        $out=[];
        foreach(array_reverse($snapshot) as $i=>$agent){
            if((int)$agent->agent_level!==$i+1) throw new DomainException('Agent levels must form L1 to L3');
            $rate=$rates->get($agent->id);
            $bp=$rate && $rate->enabled?(int)$rate->rate_bp:0;
            if($bp<0||$bp>10000)throw new DomainException('Invalid commission rate');
            if($i>0){
                $parent=$rates->get($out[$i-1]['agent_id']);
                if($parent && $bp>(int)$parent->max_child_rate_bp) throw new DomainException('Downline commission exceeds its parent cap');
            }
            $out[]=['agent_id'=>(int)$agent->id,'level'=>$i+1,'rate_bp'=>$bp];
        }
        return $out;
    }
    public function distributeRound(int $roundId, int $poolBasisPoints, WalletService $wallet): int {
        $cards=DB::table('bingo_cards')->where('round_id',$roundId)->orderBy('id')->get(['id','price_cents','commission_context']);
        $groups=[];
        foreach($cards as $card){
            $chain=json_decode($card->commission_context?:'[]',true)??[];
            $key=hash('sha256',json_encode($chain));
            if(!isset($groups[$key]))$groups[$key]=['stake'=>0,'card_id'=>$card->id,'agents'=>$chain,'cards'=>0];
            $groups[$key]['stake']+=(int)$card->price_cents;
            $groups[$key]['cards']++;
        }
        $agentTotal=0;
        foreach($groups as $group){
            $pool=intdiv($group['stake']*$poolBasisPoints,10000);
            $distribution=self::cascade($pool,$group['agents']);
            foreach($distribution['agents'] as $item){
                if($item['received_cents']<=0)continue;
                $reference='commission:'.$roundId.':'.$group['card_id'].':'.$item['agent_id'];
                $wallet->adjust($item['agent_id'],$item['received_cents'],'agent_commission',$reference);
                DB::table('agent_commissions')->insert(['round_id'=>$roundId,'card_id'=>$group['card_id'],'agent_id'=>$item['agent_id'],'level'=>$item['level'],'amount_cents'=>$item['received_cents'],'basis_stake_cents'=>$group['stake'],'basis_cards'=>$group['cards'],'reference'=>$reference,'created_at'=>now(),'updated_at'=>now()]);
                $agentTotal+=$item['received_cents'];
            }
        }
        return $agentTotal;
    }
}
