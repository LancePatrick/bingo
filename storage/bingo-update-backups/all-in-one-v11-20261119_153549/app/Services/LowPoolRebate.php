<?php
namespace App\Services;
use DomainException;
final class LowPoolRebate {
    public static function amount(int $cardPriceCents,int $rebateBp):int {
        if($cardPriceCents<0||$rebateBp<0||$rebateBp>10000)throw new DomainException('Invalid low-pool rebate parameters');
        return intdiv($cardPriceCents*$rebateBp,10000);
    }
}
