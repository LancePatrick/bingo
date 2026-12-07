<?php
require_once __DIR__.'/../../app/Services/BingoV15/BingoV15Live.php';
use App\Services\BingoV15\BingoV15Live;
function checkReservation($condition,$text){if(!$condition)throw new Exception($text);}
$prizes=['corners'=>5000,'line'=>5000,'checkered'=>50000];
checkReservation(BingoV15Live::committedPrizeCents([],$prizes)===0,'No reservation');
checkReservation(BingoV15Live::committedPrizeCents(['corners'],$prizes)===5000,'Single winner');
checkReservation(BingoV15Live::committedPrizeCents(['corners','corners','line'],$prizes)===15000,'Multiple winners under-reserved');
checkReservation(BingoV15Live::committedPrizeCents(['checkered'],$prizes)===50000,'Checkered prize');
try {BingoV15Live::committedPrizeCents(['not_a_pattern'],$prizes);throw new Exception('Invalid pattern accepted');}
catch (DomainException $e) {}
echo "PASS: shared pool reserves all committed winner liabilities.\n";
