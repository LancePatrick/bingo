<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('bingo:tick')->everySecond()->withoutOverlapping();

// Daily read-only verification: never alters financial records.
Schedule::command('bingo:reconcile --strict')->dailyAt('00:10')->withoutOverlapping()->appendOutputTo(storage_path('logs/bingo-reconciliation.log'));
