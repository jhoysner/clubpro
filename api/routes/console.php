<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('clubpro:sync-bcv')->twiceDaily(9, 17);
