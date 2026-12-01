<?php

namespace App\Http\Controllers;

use App\Service\TableauDeBordService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected TableauDeBordService $tableau_de_bord)
    {
    }

    public function index(Request $request)
    {
        [$du, $au] = $this->periode($request);

        return view('dashboard.index', [
            'indicateurs' => $this->tableau_de_bord->indicateurs($du, $au),
            'modules' => $this->tableau_de_bord->repartitionParModule(),
            'du' => $du,
            'au' => $au,
        ]);
    }

    /** Export CSV (séparateur « ; », encodage UTF-8 avec BOM : s'ouvre directement dans Excel). */
    public function export(Request $request)
    {
        [$du, $au] = $this->periode($request);
        $ind = $this->tableau_de_bord->indicateurs($du, $au);
        $modules = $this->tableau_de_bord->repartitionParModule();

        $lignes = [
            ['Tableau de bord', 'généré le ' . now()->format('d/m/Y H:i')],
            ['Période des paiements reçus', $du ? 'du ' . $du->format('d/m/Y') : 'depuis le début', $au ? 'au ' . $au->format('d/m/Y') : 'jusqu\'à aujourd\'hui'],
            [],
            ['Indicateur', 'Valeur'],
            ['Apprenants (fiches enregistrées)', $ind['apprenants']['total']],
            ['dont avec une inscription active', $ind['apprenants']['actifs']],
            ['Paiements reçus (FCFA)', $ind['paiements']['montant']],
            ['Nombre de versements validés', $ind['paiements']['nombre']],
            ['Versements annulés ou refusés, non comptés (FCFA)', $ind['paiements']['exclus_montant']],
            ['Nombre de versements annulés ou refusés', $ind['paiements']['exclus_nombre']],
            ['Restes à payer (FCFA)', $ind['reste']['montant']],
            ['dont en retard (FCFA)', $ind['reste']['en_retard_montant']],
            ['Inscriptions en retard de paiement', $ind['reste']['en_retard_nombre']],
            ['Cohortes en cours', $ind['cohortes']['en_cours']],
            ['Cohortes en attente', $ind['cohortes']['en_attente']],
            [],
            ['Répartition des choix de parcours par module'],
            ['Module', 'Parcours', 'Choix', 'Part (%)', 'Apprenants'],
        ];

        foreach ($modules as $m) {
            foreach ($m->parcours as $p) {
                $lignes[] = [$m->module->intitule, $p->parcours->intitule, $p->choix, $p->pourcentage, $p->apprenants];
            }
            if ($m->parcours->isEmpty()) {
                $lignes[] = [$m->module->intitule, '(aucun parcours)', 0, 0, 0];
            }
        }

        $flux = fopen('php://temp', 'r+');
        fwrite($flux, "\xEF\xBB\xBF");
        foreach ($lignes as $ligne) {
            fputcsv($flux, $ligne, ';', '"', '');
        }
        rewind($flux);
        $contenu = stream_get_contents($flux);
        fclose($flux);

        return response($contenu, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="tableau-de-bord-' . now()->format('Y-m-d') . '.csv"',
        ]);
    }

    /** Période des paiements choisie par le gestionnaire : dates facultatives, fin >= début. */
    private function periode(Request $request): array
    {
        $regles = [
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
        ];
        if ($request->filled('du')) {
            $regles['au'][] = 'after_or_equal:du';
        }

        $data = $request->validate($regles, [
            'du.date' => 'La date de début n\'est pas valide.',
            'au.date' => 'La date de fin n\'est pas valide.',
            'au.after_or_equal' => 'La date de fin doit être égale ou postérieure à la date de début.',
        ]);

        return [
            ! empty($data['du']) ? Carbon::parse($data['du'])->startOfDay() : null,
            ! empty($data['au']) ? Carbon::parse($data['au'])->startOfDay() : null,
        ];
    }
}
