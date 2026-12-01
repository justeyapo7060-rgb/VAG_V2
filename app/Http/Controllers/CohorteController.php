<?php

namespace App\Http\Controllers;

use App\Enum\CohorteStatut;
use App\Enum\InscriptionStatut;
use App\Http\Requests\CohorteRequest;
use App\Models\Cohorte;
use App\Models\Module;
use App\Service\CohorteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Cohortes créées « en attente » avec leur parcours et leur période ; elles démarrent seules
 * (6 inscrits + date de début arrivée) et se terminent avec le bouton « Terminer ».
 */
class CohorteController extends Controller
{
    public function __construct(private CohorteService $cohorte_service)
    {
    }

    public function index(Request $request)
    {
        $cohortes = $this->cohorte_service->liste($request->only(['search', 'statut']));

        return view('cohorte.index', compact('cohortes'));
    }

    public function create()
    {
        return view('cohorte.create', [
            'modules' => Module::with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')])->orderBy('created_at')->get(),
        ]);
    }

    public function store(CohorteRequest $request)
    {
        $cohorte = $this->cohorte_service->creer($request->validated());

        return redirect()->route('cohorte.show', $cohorte)->with(
            'success',
            'Cohorte « ' . $cohorte->slug . ' » créée en attente. Elle démarrera quand elle comptera '
                . CohorteService::TAILLE_MIN_COHORTE . ' inscrits, à partir du ' . $cohorte->date_debut->format('d/m/Y') . '.'
        );
    }

    /** Formulaire de modification (cohorte en attente uniquement). */
    public function edit(Cohorte $cohorte)
    {
        if (! $cohorte->est_modifiable) {
            return redirect()
                ->route('cohorte.show', $cohorte)
                ->with('error', 'Seule une cohorte en attente peut être modifiée (celle-ci est « ' . mb_strtolower($cohorte->statut->label()) . ' »).');
        }

        return view('cohorte.edit', $this->cohorte_service->edit($cohorte));
    }

    public function update(CohorteRequest $request, Cohorte $cohorte)
    {
        $cohorte = $this->cohorte_service->update($cohorte, $request->validated());

        return redirect()->route('cohorte.show', $cohorte)->with(
            'success',
            $cohorte->statut === CohorteStatut::EN_COURS
                ? 'Cohorte modifiée : elle remplit maintenant les conditions et vient de démarrer.'
                : 'Cohorte modifiée.'
        );
    }

    public function show(Cohorte $cohorte)
    {
        $cohorte->load(['parcours.module', 'lignes.inscription.apprenant']);

        // Du plus ancien au plus récent.
        $lignes = $cohorte->lignes->sortBy('created_at')->values();
        $effectif = $lignes->where('statut', '!=', InscriptionStatut::ARCHIVED)->count();
        $enAttente = $lignes->where('statut', InscriptionStatut::PENDING)->count();

        return view('cohorte.show', [
            'cohorte' => $cohorte,
            'parcours' => $cohorte->parcours,
            'lignes' => $lignes,
            'effectif' => $effectif,
            'enAttente' => $enAttente,
            'manque' => max(0, CohorteService::TAILLE_MIN_COHORTE - $enAttente),
            'placesRestantes' => max(0, CohorteService::TAILLE_COHORTE - $effectif),
            'tailleMin' => CohorteService::TAILLE_MIN_COHORTE,
        ]);
    }

    /** Bouton « Terminer » (cohorte en cours uniquement). */
    public function terminer(Cohorte $cohorte)
    {
        $this->cohorte_service->terminer($cohorte);

        return redirect()->route('cohorte.show', $cohorte)->with('success', 'Cohorte terminée.');
    }

    /** Suppression d'une cohorte vide. */
    public function destroy(Cohorte $cohorte)
    {
        $this->cohorte_service->supprimer($cohorte);

        return redirect()->route('cohorte.index')->with('success', 'Cohorte supprimée.');
    }

    /** Inscriptions en attente du même parcours, du plus ancien au plus récent. */
    public function createLignes(Cohorte $cohorte)
    {
        $cohorte->load('parcours');
        $effectif = $cohorte->effectif;
        $placesRestantes = CohorteService::TAILLE_COHORTE - $effectif;

        if (! $cohorte->est_ouverte || $placesRestantes <= 0) {
            return redirect()
                ->route('cohorte.show', $cohorte)
                ->with('error', $cohorte->est_ouverte
                    ? 'Cette cohorte contient déjà ' . CohorteService::TAILLE_COHORTE . ' inscriptions.'
                    : 'Cette cohorte est « ' . mb_strtolower($cohorte->statut->label()) . ' » : on ne peut plus y ajouter d\'inscriptions.');
        }

        return view('cohorte.ajouter-inscriptions', [
            'cohorte' => $cohorte,
            'lignes' => $this->cohorte_service->lignesAjoutables($cohorte),
            'nombreActuel' => $effectif,
            'placesRestantes' => $placesRestantes,
        ]);
    }

    public function storeLignes(Request $request, Cohorte $cohorte)
    {
        $data = $request->validate([
            'lignes' => ['required', 'array', 'min:1'],
            'lignes.*' => ['required', 'distinct', 'exists:inscription_parcours,id'],
        ]);

        try {
            $cohorte = $this->cohorte_service->ajouterLignes($cohorte, $data['lignes']);

            $message = $cohorte->statut === CohorteStatut::EN_COURS
                ? 'Inscriptions ajoutées. La cohorte est en cours.'
                : 'Inscriptions ajoutées à la cohorte.';

            return redirect()->route('cohorte.show', $cohorte)->with('success', $message);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Erreur lors de l\'ajout d\'inscriptions à la cohorte.', [
                'id_cohorte' => $cohorte->id_cohorte,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);

            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    /** Retire une inscription d'une cohorte encore en attente. */
    public function retirerLigne(Cohorte $cohorte, string $ligne)
    {
        $this->cohorte_service->retirerLigne($cohorte, $ligne);

        return redirect()->route('cohorte.show', $cohorte)->with('success', 'Inscription retirée de la cohorte.');
    }
}