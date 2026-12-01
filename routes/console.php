<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


// Rappel de solde : le dernier jour de chaque mois, à 08:00.
Schedule::command('paiements:rappel')->lastDayOfMonth('08:00');

// Cohortes : démarrage (6 inscrits + date de début arrivée) et échec (date de fin dépassée), chaque jour.
Schedule::command('cohortes:actualiser')->dailyAt('00:10');
