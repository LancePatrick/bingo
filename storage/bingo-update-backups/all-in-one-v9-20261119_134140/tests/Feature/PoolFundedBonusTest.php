<?php
namespace Tests\Feature;
use App\Services\PoolFundedBonus;
use PHPUnit\Framework\TestCase;

final class PoolFundedBonusTest extends TestCase {
    public function test_bonus_does_not_pay_without_full_reserve(): void {
        $this->assertSame(0,PoolFundedBonus::fundedPrize(99,100,1));
        $this->assertSame(100,PoolFundedBonus::fundedPrize(100,100,1));
        $this->assertSame(0,PoolFundedBonus::fundedPrize(500,100,0));
    }
    public function test_pool_and_company_share_reconcile_without_over_allocating(): void {
        for ($i=0;$i<1000;$i++) {
            $stake=random_int(100,1000000);
            $bonusBp=random_int(0,9500);
            $commissionBp=random_int(0,10000-$bonusBp);
            $bonus=PoolFundedBonus::contribution($stake,$bonusBp);
            $comm=intdiv($stake*$commissionBp,10000);
            $company=PoolFundedBonus::retainedBeforeOperatingCosts($stake,$comm,$bonus);
            $this->assertSame($stake,$bonus+$comm+$company);
        }
    }
}
