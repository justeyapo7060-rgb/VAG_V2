<?php

namespace Database\Seeders;

use App\Enum\ModePaiement;
use App\Models\Parcours;
use App\Service\ApprenantService;
use Illuminate\Database\Seeder;

/**
 * Données de développement : apprenants inscrits à des parcours, SANS cohorte
 * (on crée les cohortes depuis l'interface : 6 à 14 inscriptions au même parcours).
 */
class ApprenantSeeder extends Seeder
{
    public function __construct(protected ApprenantService $apprenantService)
    {
    }

    public function run(): void
    {
        $cuisineN1 = Parcours::where('intitule', 'Cuisine N1')->first();
        $patisserieN1 = Parcours::where('intitule', 'Pâtisserie N1')->first();
        $commis = Parcours::where('intitule', 'Commis de cuisine')->first();

        if (! $cuisineN1 || ! $patisserieN1 || ! $commis) {
            $this->command?->error('Parcours introuvables : lance d\'abord ModuleSeeder.');

            return;
        }

        $noms = ['Kouadio', 'Touré', 'Koné', 'Diomandé', 'Yao', 'Traoré', 'Diallo', 'Bamba', 'Ouattara', 'N\'guessan', 'Koffi', 'Sidibé', 'Cissé', 'Coulibaly', 'Zouzoua', 'Gnakpa'];
        $prenoms = ['ahmed sylvain', 'marie-emmanuelle', 'ibrahim', 'fatoumata junior', 'christian', 'alima', 'cheick tidiane', 'grâce carole', 'ousseynou', 'jean-baptiste', 'awa laetitia', 'mohamed lamine', 'charlotte dany', 'arnaud', 'rokya', 'yves michel'];

        $i = 0;
        $creer = function (array $parcours, int $acompte) use (&$i, $noms, $prenoms) {
            $i++;
            $this->apprenantService->inscrire(
                [
                    'nom' => $noms[$i % count($noms)],
                    'prenoms' => $prenoms[$i % count($prenoms)],
                    'email' => "apprenant{$i}@example.com",
                    'telephone' => '07' . str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                ],
                array_map(fn (Parcours $p) => $p->id_parcours, $parcours),
                $acompte,
                $i % 2 === 0 ? ModePaiement::MOBILE_MONEY : ModePaiement::ESPECE,
            );
        };

        $this->command?->info('14 apprenants inscrits à « Cuisine N1 »...');
        for ($n = 0; $n < 14; $n++) {
            $creer([$cuisineN1], 100000);
        }

        $this->command?->info('7 apprenants inscrits à « Pâtisserie N1 »...');
        for ($n = 0; $n < 7; $n++) {
            $creer([$patisserieN1], 100000);
        }

        $this->command?->info('2 apprenants inscrits à deux parcours (« Cuisine N1 » + « Commis de cuisine »)...');
        for ($n = 0; $n < 2; $n++) {
            $creer([$cuisineN1, $commis], 200000);
        }
    }
}
