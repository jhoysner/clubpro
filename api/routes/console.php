<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('clubpro:sync-bcv')->twiceDaily(9, 17);
Schedule::command('clubpro:backup')->dailyAt('03:00');
