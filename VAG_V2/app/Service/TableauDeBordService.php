<?php

namespace App\Service;

use App\Enum\CohorteStatut;
use App\Enum\InscriptionStatut;
use App\Enum\VersementStatut;
use App\Models\Apprenant;
use App\Models\Cohorte;
use App\Models\Inscription;
use App\Models\InscriptionParcours;
use App\Models\Module;
use App\Models\Versement;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/** Chiffres du tableau de bord et répartition des choix de parcours par module. */
class TableauDeBordService
{
    public function __construct(protected VersementService $versements)
    {
    }

    /**
     * @param  CarbonInterface|null  $du  début de la période des paiements reçus (inclus) ; null = depuis le début
     * @param  CarbonInterface|null  $au  fin de la période (incluse) ; null = jusqu'à aujourd'hui
     *
     * Seuls les « paiements reçus » dépendent de la période : les restes à payer décrivent la situation actuelle.
     */
    public function indicateurs(?CarbonInterface $du = null, ?CarbonInterface $au = null): array
    {
        $periode = fn ($q) => $q
            ->when($du, fn ($q) => $q->whereDate('date_paiement', '>=', $du))
            ->when($au, fn ($q) => $q->whereDate('date_paiement', '<=', $au));

        // Paiements reçus = versements validés ; les annulés et refusés ne sont jamais comptés.
        $recus = $periode(Versement::query()->where('statut', VersementStatut::VALIDE->value));
        $exclus = $periode(Versement::query()->whereIn('statut', [VersementStatut::ANNULE->value, VersementStatut::REFUSE->value]));

        // Restes à payer : inscriptions non archivées, total dû - versements validés (même règle que la page Impayés).
        $inscriptions = Inscription::query()
            ->where('statut', '!=', InscriptionStatut::ARCHIVED->value)
            ->withSum(['versements as paye' => fn ($q) => $q->where('statut', VersementStatut::VALIDE->value)], 'montant')
            ->get();

        $totalDu = (int) $inscriptions->sum('montant_total');
        $reste = (int) $inscriptions->sum(fn ($i) => max(0, (int) $i->montant_total - (int) $i->paye));

        $retard = $this->versements->impayes()['resume'];

        $cohortes = Cohorte::query()
            ->selectRaw('statut, COUNT(*) as n')
            ->groupBy('statut')
            ->pluck('n', 'statut');

        return [
            'apprenants' => [
                'total' => Apprenant::count(),
                'actifs' => Apprenant::whereHas('inscriptions', fn ($q) => $q->actives())->count(),
            ],
            'paiements' => [
                'montant' => (int) $recus->sum('montant'),
                'nombre' => (clone $recus)->count(),
                'exclus_montant' => (int) $exclus->sum('montant'),
                'exclus_nombre' => (clone $exclus)->count(),
                'du' => $du,
                'au' => $au,
            ],
            'reste' => [
                'montant' => $reste,
                'total_du' => $totalDu,              // disponible pour un futur « taux de recouvrement »
                'en_retard_montant' => (int) $retard['reste_en_retard'],
                'en_retard_nombre' => (int) $retard['nb_en_retard'],
            ],
            'cohortes' => [
                'en_cours' => (int) ($cohortes[CohorteStatut::EN_COURS->value] ?? 0),
                'en_attente' => (int) ($cohortes[CohorteStatut::EN_ATTENTE->value] ?? 0),
            ],
        ];
    }

    /**
     * Un diagramme par module : les parts sont ses parcours. On compte les CHOIX de parcours (lignes d'inscription
     * non archivées, parcours terminés inclus), car un apprenant peut prendre plusieurs parcours du même module.
     * Les modules et parcours créés plus tard apparaissent automatiquement.
     *
     * @return Collection<int, object{module: Module, total: int, apprenants: int, parcours: Collection}>
     */
    public function repartitionParModule(): Collection
    {
        $base = fn () => InscriptionParcours::query()
            ->join('inscriptions', 'inscriptions.id_inscription', '=', 'inscription_parcours.id_inscription')
            ->where('inscription_parcours.statut', '!=', InscriptionStatut::ARCHIVED->value);

        $parParcours = $base()
            ->groupBy('inscription_parcours.id_parcours')
            ->selectRaw('inscription_parcours.id_parcours as id_parcours, COUNT(*) as choix, COUNT(DISTINCT inscriptions.id_apprenant) as apprenants')
            ->get()
            ->keyBy('id_parcours');

        $parModule = $base()
            ->join('parcours', 'parcours.id_parcours', '=', 'inscription_parcours.id_parcours')
            ->groupBy('parcours.id_module')
            ->selectRaw('parcours.id_module as id_module, COUNT(DISTINCT inscriptions.id_apprenant) as apprenants')
            ->get()
            ->keyBy('id_module');

        return Module::query()
            ->with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')->orderBy('intitule')])
            ->orderBy('created_at')
            ->get()
            ->map(function (Module $module) use ($parParcours, $parModule) {
                $choix = $module->parcours->map(fn ($p) => (int) ($parParcours->get($p->id_parcours)->choix ?? 0))->values();
                $pourcentages = $this->pourcentagesEntiers($choix->all());

                return (object) [
                    'module' => $module,
                    'total' => (int) $choix->sum(),
                    'apprenants' => (int) ($parModule->get($module->id_module)->apprenants ?? 0),
                    'parcours' => $module->parcours->values()->map(fn ($p, $i) => (object) [
                        'parcours' => $p,
                        'choix' => $choix[$i],
                        'pourcentage' => $pourcentages[$i],
                        'apprenants' => (int) ($parParcours->get($p->id_parcours)->apprenants ?? 0),
                    ]),
                ];
            });
    }

    /**
     * Pourcentages entiers dont la somme fait toujours 100 (méthode du plus fort reste) : [1,1,1] -> [34,33,33].
     * Un parcours sans choix reste à 0 %.
     *
     * @param  array<int, int>  $valeurs
     * @return array<int, int>
     */
    public function pourcentagesEntiers(array $valeurs): array
    {
        $valeurs = array_values($valeurs);
        $total = array_sum($valeurs);

        if ($total <= 0) {
            return array_fill(0, count($valeurs), 0);
        }

        $exacts = array_map(fn ($v) => $v * 100 / $total, $valeurs);
        $bases = array_map(fn ($e) => (int) floor($e), $exacts);
        $reste = 100 - array_sum($bases);

        $fractions = [];
        foreach ($exacts as $i => $e) {
            $fractions[$i] = $e - floor($e);
        }
        arsort($fractions);   // tri stable : à égalité, le premier parcours est servi d'abord

        foreach (array_keys($fractions) as $i) {
            if ($reste <= 0) {
                break;
            }
            if ($valeurs[$i] > 0) {
                $bases[$i]++;
                $reste--;
            }
        }

        return $bases;
    }
}
