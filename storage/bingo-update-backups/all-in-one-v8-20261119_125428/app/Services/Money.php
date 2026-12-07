<?php
namespace App\Services;
final class Money {
 public static function cents(string|int|float $value):int {if(!preg_match('/^\d+(?:\.\d{1,2})?$/',(string)$value))throw new \InvalidArgumentException('Invalid amount');[$whole,$decimal]=array_pad(explode('.',(string)$value),2,'');return (int)$whole*100+(int)str_pad($decimal,2,'0');}
 public static function display(int $cents):string{return '₱'.number_format($cents/100,2);}
}
