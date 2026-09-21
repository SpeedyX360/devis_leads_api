<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Exige, sur le serveur, la ligne cron de Laravel : * * * * * php artisan schedule:run
// Le verrou expire après 10 min, pour qu'une exécution plantée ne bloque pas les suivantes.
Schedule::command('site:verifier')->everyFiveMinutes()->withoutOverlapping(10);
