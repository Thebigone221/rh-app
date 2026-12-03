<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('conge:acquerir')->monthlyOn(1, '00:00');
Schedule::command('conge:notifier-fin')->dailyAt('08:00');
Schedule::command('communication:envoyer')->everyMinute();
