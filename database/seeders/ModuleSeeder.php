<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Parcours;
use Illuminate\Database\Seeder;

/**
 * Données de développement : la grille « Vue d'ensemble des parcours de formation ».
 * Les parcours se saisissent normalement à la main depuis la page Module : ce seeder ne sert qu'à
 * démarrer avec un catalogue réaliste. Vérifie les tarifs ci-dessous avant tout usage réel.
 */
class ModuleSeeder extends Seeder
{
    public function run(): void
    {
        $catalogue = [
            'Cuisine professionnelle' => [
                'description' => 'Du fondamental à la gestion avancée d\'un poste en cuisine.',
                'parcours' => [
                    ['Cuisine N1', 1, 255000],
                    ['Cuisine N2', 1, 225000],
                    ['Cuisine N3', 1, 260000],
                    ['Commis de cuisine', 3, 640000],
                    ['Cuisinier professionnel', 6, 960000],
                    ['Chef de partie', 12, 1360000],
                ],
            ],
            'Pâtisserie professionnelle' => [
                'description' => 'Les fondamentaux puis le perfectionnement en pâtisserie.',
                'parcours' => [
                    ['Pâtisserie N1', 1, 285000],
                    ['Pâtisserie N2', 1, 265000],
                ],
            ],
        ];

        foreach ($catalogue as $intitule => $donnees) {
            $module = Module::updateOrCreate(['intitule' => $intitule], ['description' => $donnees['description']]);

            foreach ($donnees['parcours'] as [$nom, $duree, $prix]) {
                Parcours::updateOrCreate(
                    ['id_module' => $module->id_module, 'intitule' => $nom],
                    ['duree_mois' => $duree, 'prix' => $prix],
                );
            }
        }

        $this->command?->info('Modules et parcours créés.');
    }
}
