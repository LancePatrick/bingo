<?php
$environment = env('APP_ENV', 'production');
$localTest = in_array($environment, ['local', 'testing'], true);
$betFlag = filter_var(env('BINGO_ACCEPT_BETS', true), FILTER_VALIDATE_BOOLEAN);
$loadFlag = filter_var(env('BINGO_MANUAL_LOAD_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
$publicRequested = filter_var(env('BINGO_PUBLIC_GAME_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
$botRequested = filter_var(env('BINGO_BOTS_ENABLED', false), FILTER_VALIDATE_BOOLEAN);
$appUrl = (string) env('APP_URL', '');

// Permanent public-family deployment gate.
// The existing deployment can keep the legacy BINGO_ACCEPT_BETS and
// BINGO_MANUAL_LOAD_ENABLED flags false; this explicit production gate enables
// card purchases and the existing manual wallet/load/withdrawal request flows.
$publicGame = $publicRequested
    && $environment === 'production'
    && str_starts_with($appUrl, 'https://')
    && env('DB_CONNECTION') === 'mysql'
    && in_array(env('DB_HOST'), ['127.0.0.1', 'localhost'], true)
    && env('DB_DATABASE') === 'bingo_interactive'
    && !env('DB_URL') && !env('DATABASE_URL')
    && !filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN);

return [
    'public_game_requested' => $publicRequested,
    'public_game_mode' => $publicGame,
    'accept_bets' => ($localTest && $betFlag) || $publicGame,
    'manual_load_enabled' => $localTest || $loadFlag || $publicGame,
    'real_money_enabled' => false,
    // Family-game bots are display-only. They never enter winner settlement, wallets, pools, commissions, or cashout records.
    'bots_requested' => $botRequested,
    'bots_enabled' => $botRequested && ($localTest || $publicGame),
    'demo_winners_enabled' => $botRequested && ($localTest || $publicGame),
    'currency' => 'PHP',
];
