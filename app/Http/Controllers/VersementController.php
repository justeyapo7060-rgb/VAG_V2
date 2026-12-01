<?php

namespace App\Http\Controllers;

use App\Enum\ModePaiement;
use App\Http\Requests\VersementRequest;
use App\Models\Cohorte;
use App\Models\Inscription;
use App\Service\VersementService;
use Illuminate\Http\Request;
use Spatie\LaravelPdf\Facades\Pdf;

use function Spatie\LaravelPdf\Support\pdf;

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
      public function recu(\App\Models\Versement $versement)
    {
        return view('versement.recu', $this->donneesRecu($versement));
    }

    public function recuPdf(\App\Models\Versement $versement)
    {
        set_time_limit(120);
        $data = $this->donneesRecu($versement);
        $data['pourPdf'] = true;
        $footerHtml = '
        <table style="width: 100%; border-collapse: collapse; font-family: Arial, Helvetica, sans-serif; font-size: 10px; color: #252525; padding: 0 10mm;">
            <tr>
                <td style="vertical-align: bottom; text-align: left;">
                    <strong style="font-size: 12px;">Merci pour votre confiance !</strong>
                    <div style="color: #727272; font-size: 9px; margin-top: 2px;">Conservez ce reçu comme preuve de paiement.</div>
                </td>
                <td style="vertical-align: bottom; text-align: right;">
                    <div style="display: inline-block; min-width: 160px; border-top: 1px solid #555555; padding-top: 5px; font-size: 9px; color: #666666; text-align: center;">
                        Administration / Comptabilité
                    </div>
                </td>
            </tr>
        </table>
    ';

        return pdf::view('versement.recu', $data)
            ->format('a4')
            ->footerHtml($footerHtml)
            ->margins(8, 10, 8, 10)
            ->name("recu-{$versement->reference}.pdf")
            ->download();
    }

    private function donneesRecu(\App\Models\Versement $versement): array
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

        return compact(
            'versement', 'inscription', 'apprenant', 'totalInscription',
            'totalPaye', 'montantVersementActuel', 'reste', 'versementsValides'
        );
    }
}
