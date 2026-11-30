<?php

namespace App\Http\Controllers;

use App\Enum\ModePaiement;
use App\Http\Requests\VersementRequest;
use App\Models\Cohorte;
use App\Models\Inscription;
use App\Service\VersementService;
use Illuminate\Http\Request;

/** Ex-PaiementController : les versements se consultent et s'enregistrent par inscription. */
class VersementController extends Controller
{
    public function __construct(protected VersementService $versement_service)
    {
    }

    public function impayes(Request $request)
    {
        $cohorteId = $request->query('cohorte') ?: null;
        $seulementRetard = $request->boolean('retard');

        ['lignes' => $lignes, 'resume' => $resume] = $this->versement_service->impayes($cohorteId, $seulementRetard);
        $cohortes = Cohorte::orderByDesc('lancee_le')->get(['id_cohorte', 'slug']);

        return view('versement.impayes', compact('lignes', 'resume', 'cohortes', 'cohorteId', 'seulementRetard'));
    }

    public function index(Inscription $inscription)
    {
        $inscription->load(['apprenant', 'lignes.parcours', 'lignes.cohorte']);
        $versements = $inscription->versements()->orderBy('cycle')->orderBy('numero')->get();

        [$cycleSuivant, $numeroSuivant] = $this->versement_service->prochainCycleEtNumero($inscription);

        return view('versement.index', compact('inscription', 'versements', 'cycleSuivant', 'numeroSuivant'));
    }

    /** Affiche un reçu imprimable pour un versement précis. */
    public function recu(\App\Models\Versement $versement)
    {
        $versement->load(['inscription.apprenant', 'inscription.versements']);
        $inscription = $versement->inscription;
        $apprenant = $inscription->apprenant;
        $totalInscription = (int) $inscription->montant_total;
        $versementsValides = $inscription->versements
            ->filter(fn ($v) => $v->statut === \App\Enum\VersementStatut::VALIDE)
            ->sortBy(fn ($v) => $v->date_paiement?->timestamp ?? 0)
            ->values();
        $totalPaye = (int) $versementsValides->sum('montant');
        $montantVersementActuel = (int) $versement->montant;
        $reste = max(0, $totalInscription - $totalPaye);

        return view('versement.recu', compact(
            'versement', 'inscription', 'apprenant', 'totalInscription',
            'totalPaye', 'montantVersementActuel', 'reste', 'versementsValides'
        ));
    }


    public function store(VersementRequest $request, Inscription $inscription)
    {
        $data = $request->validated();

        $versement = $this->versement_service->enregistrer(
            $inscription,
            (int) $data['montant'],
            ModePaiement::from($data['mode_paiement']),
            $data['reference_transaction'] ?? null,
        );

        return redirect()
            ->route('versement.index', $inscription)
            ->with('success', "Versement n°{$versement->numero} enregistré ({$versement->reference}).");
    }
}
