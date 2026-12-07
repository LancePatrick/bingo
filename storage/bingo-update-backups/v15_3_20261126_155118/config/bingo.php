<?php
return [
    'accept_bets'=>in_array(env('APP_ENV','production'),['local','testing'],true)&&filter_var(env('BINGO_ACCEPT_BETS',true),FILTER_VALIDATE_BOOLEAN),
    'manual_load_enabled'=>in_array(env('APP_ENV','production'),['local','testing'],true)||filter_var(env('BINGO_MANUAL_LOAD_ENABLED',false),FILTER_VALIDATE_BOOLEAN),
    'real_money_enabled'=>false,
    // Demo winner activity is local/testing only and has zero financial side effects.
    'demo_winners_enabled'=>in_array(env('APP_ENV','production'),['local','testing'],true)
        && filter_var(env('BINGO_DEMO_MODE',true),FILTER_VALIDATE_BOOLEAN),
    'currency'=>'PHP',
];
