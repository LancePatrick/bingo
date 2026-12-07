<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('bingo:tick')->everySecond()->withoutOverlapping();
