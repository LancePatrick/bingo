<?php
return [
    'accept_bets'=>in_array(env('APP_ENV','production'),['local','testing'],true)&&filter_var(env('BINGO_ACCEPT_BETS',true),FILTER_VALIDATE_BOOLEAN),
    'manual_load_enabled'=>in_array(env('APP_ENV','production'),['local','testing'],true)||filter_var(env('BINGO_MANUAL_LOAD_ENABLED',false),FILTER_VALIDATE_BOOLEAN),
    'real_money_enabled'=>false,
    'demo_winners_enabled'=>false,
    'currency'=>'PHP',
];
