<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('talenthub:purge')->dailyAt('02:30');
Schedule::command('talenthub:remind')->hourly();
Schedule::command('talenthub:close-expired')->dailyAt('00:10');
Schedule::command('talenthub:check-conflicts')->everyThirtyMinutes();
Schedule::command('talenthub:bill')->dailyAt('03:00');
Schedule::command('talenthub:quota-alerts')->dailyAt('08:00');
