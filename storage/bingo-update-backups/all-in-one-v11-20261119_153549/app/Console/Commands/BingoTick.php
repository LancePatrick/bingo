<?php
namespace App\Console\Commands;
use App\Services\BingoEngine;
use Illuminate\Console\Command;
class BingoTick extends Command {protected $signature='bingo:tick';protected $description='Advance time-based Bingo rounds and draw balls';public function handle(BingoEngine $engine):int{$engine->current();$engine->tick();return self::SUCCESS;}}
