<?php
$root = dirname(__DIR__);
function source(string $rel): string {
    global $root;
    $file = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_file($file)) throw new RuntimeException('Missing source: ' . $rel);
    return file_get_contents($file);
}
function includes(string $rel, string $needle): void {
    if (!str_contains(source($rel), $needle)) throw new RuntimeException("Missing required implementation in $rel: $needle");
}
foreach (['app/Http/Controllers/BingoChatController.php','app/Http/Controllers/LoadTargetController.php',
    'app/Http/Controllers/RoundCancellationController.php','app/Http/Controllers/RoundDetailController.php',
    'app/Http/Controllers/CashReceiptController.php','app/Http/Controllers/NotificationController.php',
    'app/Console/Commands/BingoReconcile.php','app/Services/BingoWinnerFeed.php',
    'app/Services/BingoVirtualParticipants.php','app/Services/BingoPresence.php',
    'resources/views/portal/pages/chat-moderation.blade.php','resources/views/portal/round-detail.blade.php',
    'resources/views/notifications.blade.php','public/assets/bingo-community.js',
    'database/migrations/2026_11_19_000009_add_game_chat_and_presence.php',
    'database/migrations/2026_11_19_000010_add_round_cancellation_audit.php',
    'database/migrations/2026_11_19_000011_add_private_receipt_path.php'] as $file) source($file);
includes('routes/web.php', "Route::post('/admin/rounds/{round}/cancel'");
includes('routes/web.php', "Route::get('/api/chat'");
includes('routes/web.php', "Route::get('/api/load-targets'");
includes('routes/web.php', "Route::get('/notifications'");
includes('app/Http/Controllers/LoadTargetController.php', "->where('parent_agent_id',\$actor->id)");
includes('app/Http/Controllers/BingoChatController.php', "abort_unless(\$request->user()->role==='player',403)");
includes('app/Http/Controllers/BingoChatController.php', "->where('u.role', 'player')");
includes('app/Http/Controllers/GameController.php', "'includes_virtual_participants'=>true");
includes('resources/views/game.blade.php', 'virtual-participants');
includes('app/Services/BingoVirtualParticipants.php', "' · Virtual'");
includes('app/Services/BingoVirtualParticipants.php', 'display-only');
includes('app/Services/BingoWinnerFeed.php', "where('c.winner',true)");
includes('app/Services/AgentCommissionService.php', '$card->commission_context');
includes('app/Services/CommissionRateManagement.php', 'max_child_rate_bp');
includes('app/Services/CashRequestService.php', "'receipt_path'=>\$receiptPath");
includes('routes/console.php', "bingo:reconcile --strict");
includes('database/migrations/2026_11_19_000008_create_agent_downline_load_transfers.php', 'adl_receiver_created_idx');
includes('public/assets/bingo-community.js', 'result-winner');
includes('public/assets/bingo-community.js', 'chat-messages');
$settings = source('app/Services/BingoSettings.php');
if (!preg_match("/'virtual_participant_max'=>0/", $settings)) throw new RuntimeException('Virtual guests must be off by default');
$virtual = source('app/Services/BingoVirtualParticipants.php');
foreach (['bingo_cards', 'wallet_entries', 'agent_commissions'] as $financialTable) {
    if (str_contains($virtual, $financialTable)) throw new RuntimeException('Virtual guests must not create real-money records');
}
require_once $root.'/app/Services/AgentCommissionService.php';
for($n=0;$n<2000;$n++) {
    $pool=random_int(0,100000);
    $rates=[random_int(0,10000),random_int(0,10000),random_int(0,10000)];
    $result=\App\Services\AgentCommissionService::cascade($pool,[
        ['agent_id'=>10,'level'=>1,'rate_bp'=>$rates[0]],
        ['agent_id'=>20,'level'=>2,'rate_bp'=>$rates[1]],
        ['agent_id'=>30,'level'=>3,'rate_bp'=>$rates[2]],
    ]);
    $received=array_sum(array_column($result['agents'],'received_cents'));
    if ($result['owner_cents']+$received!==$pool) throw new RuntimeException('Commission conservation failed');
}
$count=count(glob($root.'/public/assets/calls/*.mp3'));
if ($count!==75) throw new RuntimeException('Expected 75 Bingo number voice recordings, found '.$count);
if (!is_file($root.'/public/assets/bouncy-groove.mp3')) throw new RuntimeException('Missing Bouncy Groove soundtrack');
echo "PASS: v11 critical source integrations, 75 audio clips, 2000 commission allocations, and nondeceptive virtual count rules.\n";
