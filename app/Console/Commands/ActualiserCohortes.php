<?php

namespace App\Console\Commands;

use App\Service\CohorteService;
use Illuminate\Console\Command;

class ActualiserCohortes extends Command
{
    protected $signature = 'cohortes:actualiser';

    protected $description = 'Démarre les cohortes prêtes (6 inscrits + date de début arrivée) et met en échec celles dont la date de fin est dépassée';

    public function handle(CohorteService $cohortes): int
    {
        $resultat = $cohortes->actualiser();

        $this->info("{$resultat['demarrees']} cohorte(s) démarrée(s), {$resultat['echecs']} cohorte(s) en échec.");

        return self::SUCCESS;
    }
}
