<?php

namespace App\Console\Commands;

use App\Enum\InscriptionStatut;
use App\Models\Inscription;
use App\Notifications\RappelPaiement;
use Illuminate\Console\Command;

class RappelPaiements extends Command
{
    protected $signature = 'paiements:rappel {--dry-run : Liste les apprenants concernés sans envoyer d\'e-mail}';

    protected $description = 'Envoie un rappel de paiement aux apprenants dont l\'inscription n\'est pas soldée';

    public function handle(): int
    {
        $envoyes = 0;

        Inscription::query()
            ->where('statut', '!=', InscriptionStatut::ARCHIVED->value)
            ->with('apprenant')
            ->lazyById(200, 'id_inscription')
            ->each(function (Inscription $inscription) use (&$envoyes) {
                $apprenant = $inscription->apprenant;

                if (! $apprenant || $inscription->montant_total <= 0 || $inscription->reste_a_payer <= 0) {
                    return;
                }

                if ($this->option('dry-run')) {
                    $this->line("[dry-run] {$apprenant->matricule} — reste {$inscription->reste_a_payer} FCFA");
                } else {
                    $apprenant->notify(RappelPaiement::pour($inscription));
                }
                $envoyes++;
            });

        $this->info("{$envoyes} rappel(s) " . ($this->option('dry-run') ? 'à envoyer.' : 'envoyé(s).'));

        return self::SUCCESS;
    }
}
