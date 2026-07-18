<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Tâches planifiées (nécessite `php artisan schedule:work` en dev ou un cron
 * `* * * * * cd /app && php artisan schedule:run` en production).
 */

// Purge des tokens Sanctum expirés.
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Purge des notifications de plus de 90 jours (cf. Notification::prunable()).
Schedule::command('model:prune')->daily();
