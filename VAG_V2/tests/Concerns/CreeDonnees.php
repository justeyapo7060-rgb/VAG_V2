<?php

namespace Tests\Concerns;

use App\Models\Apprenant;
use App\Models\Cohorte;
use App\Models\Inscription;
use App\Models\InscriptionParcours;
use App\Models\Module;
use App\Models\Parcours;
use App\Service\ApprenantService;
use App\Service\CohorteService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Données de test : modules, parcours, apprenants inscrits, lignes en attente de cohorte. */
trait CreeDonnees
{
    private int $compteurApprenants = 0;

    protected function creerModule(string $intitule = 'Cuisine professionnelle'): Module
    {
        return Module::create(['intitule' => $intitule, 'description' => 'Module de test']);
    }

    protected function creerParcours(?Module $module = null, string $intitule = 'Cuisine N1', int $prix = 255000, int $duree = 1): Parcours
    {
        return Parcours::create([
            'id_module' => ($module ?? $this->creerModule())->id_module,
            'intitule' => $intitule,
            'duree_mois' => $duree,
            'prix' => $prix,
        ]);
    }

    /** Inscrit un nouvel apprenant (via le service) et retourne son inscription active. */
    protected function inscrire(array $parcours, int $acompte, ?string $email = null): Inscription
    {
        $this->compteurApprenants++;

        $apprenant = app(ApprenantService::class)->inscrire(
            [
                'nom' => 'Kone',
                'prenoms' => 'Awa',
                'email' => $email ?? "apprenant{$this->compteurApprenants}@test.ci",
                'telephone' => '+2250700000000',
            ],
            array_map(fn (Parcours $p) => $p->id_parcours, $parcours),
            $acompte,
        );

        return $apprenant->inscriptionActive;
    }

    /** Inscrit $n apprenants au parcours et retourne les ids de leurs lignes (en attente de cohorte). */
    protected function lignesEnAttente(Parcours $parcours, int $n): Collection
    {
        for ($i = 0; $i < $n; $i++) {
            $this->inscrire([$parcours], 1000);
        }

        return InscriptionParcours::where('id_parcours', $parcours->id_parcours)
            ->whereNull('id_cohorte')
            ->orderBy('created_at')
            ->pluck('id');
    }

    /** Crée une cohorte « en attente » (par défaut : début aujourd'hui, fin dans 3 mois). */
    protected function creerCohorte(Parcours $parcours, ?Carbon $debut = null, ?Carbon $fin = null): Cohorte
    {
        $debut ??= today();

        return app(CohorteService::class)->creer([
            'id_parcours' => $parcours->id_parcours,
            'date_debut' => $debut->toDateString(),
            'date_fin' => ($fin ?? $debut->copy()->addMonths(3))->toDateString(),
        ]);
    }

    protected function apprenantDe(Inscription $inscription): Apprenant
    {
        return $inscription->apprenant;
    }
}
