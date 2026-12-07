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
    public function snapshot(int $userId): array {
        $user=DB::table('users')->where('id',$userId)->first();
        if(!$user)throw new DomainException('Player not found');
        $id=$user->parent_agent_id;$list=[];$visited=[];
        while($id!==null){
            if(isset($visited[$id])||count($list)>=3)throw new DomainException('Invalid referral hierarchy');
            $visited[$id]=true;
            $agent=DB::table('users')->where('id',$id)->first();
            if(!$agent||$agent->role!=='agent'||(int)$agent->agent_level<1|| (int)$agent->agent_level>3)throw new DomainException('Invalid agent referral');
            $setting=DB::table('commission_rates')->where('agent_id',$id)->first(['rate_bp','enabled']);
            $rate=$setting && $setting->enabled ? (int)$setting->rate_bp : 0;
            $list[]=['agent_id'=>(int)$agent->id,'level'=>(int)$agent->agent_level,'rate_bp'=>$rate];
            $id=$agent->parent_agent_id;
        }
        $list=array_reverse($list);
        foreach($list as $i=>$agent)if($agent['level']!==$i+1)throw new DomainException('Agent ancestry is inconsistent');
        return $list;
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
