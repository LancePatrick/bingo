<?php
namespace Tests\Feature;
use App\Services\BingoEngine;
use App\Services\AgentCommissionService;
use PHPUnit\Framework\TestCase;
class BingoEngineTest extends TestCase {
    public function test_card_generator_1000_samples():void {
        for($k=0;$k<1000;$k++){$card=BingoEngine::generateCard();$this->assertCount(25,$card);$this->assertSame(0,$card[12]);$this->assertCount(25,array_unique($card));foreach($card as $i=>$n){if($i===12)continue;$col=$i%5;$this->assertGreaterThanOrEqual($col*15+1,$n);$this->assertLessThanOrEqual($col*15+15,$n);}}
    }
    public function test_all_six_winning_patterns():void {
        $card=BingoEngine::generateCard();
        $indices=[
            'corners'=>[0,4,20,24],
            'line'=>[0,1,2,3,4],
            'x'=>[0,4,6,8,12,16,18,20,24],
            'checkered'=>array_values(array_filter(range(0,24),fn($i)=>(intdiv($i,5)+($i%5))%2===0)),
            'plus'=>[2,7,10,11,12,13,14,17,22],
            'blackout'=>range(0,24),
        ];
        foreach($indices as $pattern=>$positions){$called=array_values(array_filter(array_map(fn($i)=>$card[$i],$positions)));$this->assertTrue(BingoEngine::hasPattern($card,$called,$pattern),$pattern);}
        $this->assertFalse(BingoEngine::hasPattern($card,[],'blackout'));
    }
    public function test_commission_cascade_reconciles():void {
        for($k=0;$k<1000;$k++){
            $pool=random_int(0,100000);$rates=[random_int(0,10000),random_int(0,10000),random_int(0,10000)];
            $chain=[];foreach($rates as $i=>$rate)$chain[]=['level'=>$i+1,'agent_id'=>$i+10,'rate_bp'=>$rate];
            $result=AgentCommissionService::cascade($pool,$chain);
            $this->assertSame($pool,$result['owner_cents']+array_sum(array_column($result['agents'],'received_cents')));
            $this->assertGreaterThanOrEqual(0,$result['owner_cents']);
            foreach($result['agents'] as $agent)$this->assertGreaterThanOrEqual(0,$agent['received_cents']);
        }
    }
}
