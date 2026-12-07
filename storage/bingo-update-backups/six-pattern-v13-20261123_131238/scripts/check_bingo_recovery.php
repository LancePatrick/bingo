<?php

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$needed = ['users', 'wallets', 'wallet_entries', 'bingo_rounds', 'bingo_chat_controls', 'bingo_chat_messages', 'bingo_online_players'];
foreach ($needed as $table) {
    if (!Schema::hasTable($table)) {
        fwrite(STDERR, "MISSING TABLE: {$table}. Run php artisan migrate and check for errors.\n");
        exit(2);
    }
}
if (!Schema::hasColumn('bingo_chat_controls', 'virtual_max')) {
    fwrite(STDERR, "MISSING COLUMN: bingo_chat_controls.virtual_max\n");
    exit(3);
}

try {
    $count = DB::table('wallets')->count();
    $nonzero = DB::table('wallets')->where('balance_cents', '!=', 0)->count();
    $entries = DB::table('wallet_entries')->count();
    $recentRound = DB::table('bingo_rounds')->orderByDesc('id')->first();
    if ($recentRound) {
        app(\App\Services\BingoVirtualParticipants::class)->summary($recentRound);
    }
    app(\App\Services\BingoPresence::class)->online();
    echo "PASS: Required game/chat database tables and virtual settings exist.\n";
    echo "Wallet records: {$count}; nonzero wallet records: {$nonzero}; ledger entries: {$entries}.\n";
    echo "Game state support queries completed without a database exception.\n";
    exit(0);
} catch (\Throwable $e) {
    fwrite(STDERR, 'CHECK FAILED: '.$e->getMessage()."\n");
    exit(4);
}
