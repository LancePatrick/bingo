<?php
$environment = env('APP_ENV','production');
$localTest = in_array($environment,['local','testing'],true);
$betFlag = filter_var(env('BINGO_ACCEPT_BETS',true),FILTER_VALIDATE_BOOLEAN);
$loadFlag = filter_var(env('BINGO_MANUAL_LOAD_ENABLED',false),FILTER_VALIDATE_BOOLEAN);
$cloudRequested = filter_var(env('BINGO_CLOUD_TEST_MODE',false),FILTER_VALIDATE_BOOLEAN);
// This database is the dedicated, private DigitalOcean test database only.
$cloudTest = $cloudRequested
    && $environment === 'production'
    && env('APP_URL') === 'http://localhost:8080'
    && env('DB_CONNECTION') === 'mysql'
    && in_array(env('DB_HOST'),['127.0.0.1','localhost'],true)
    && env('DB_DATABASE') === 'bingo_interactive'
    && filter_var(env('BINGO_ACCEPT_BETS',true),FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE) === false
    && filter_var(env('BINGO_MANUAL_LOAD_ENABLED',true),FILTER_VALIDATE_BOOLEAN,FILTER_NULL_ON_FAILURE) === false
    && !env('DB_URL') && !env('DATABASE_URL')
    && !filter_var(env('APP_DEBUG',false),FILTER_VALIDATE_BOOLEAN);
return [
    'cloud_test_requested'=>$cloudRequested,
    'cloud_test_mode'=>$cloudTest,
    'accept_bets'=>($localTest && $betFlag) || $cloudTest,
    'manual_load_enabled'=>$localTest || $loadFlag || $cloudTest,
    'real_money_enabled'=>false,
    'demo_winners_enabled'=>false,
    'currency'=>'PHP',
];
