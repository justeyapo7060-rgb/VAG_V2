<?php

namespace App\Http\Controllers;

use App\Enum\ModePaiement;
use App\Http\Requests\InscriptionRequest;
use App\Models\Apprenant;
use App\Models\Module;
use App\Service\InscriptionService;

/**
 * Ajout de parcours pour un apprenant existant :
 * - il a une inscription active  -> les parcours rejoignent cette inscription ;
 * - sinon                        -> une nouvelle inscription est ouverte (acompte obligatoire).
 */
class InscriptionController extends Controller
{
    public function __construct(protected InscriptionService $inscription_service)
    {
    }

    public function create(Apprenant $apprenant)
    {
        $apprenant->load('inscriptionActive.lignes.parcours');

        return view('inscription.create', [
            'apprenant' => $apprenant,
            'inscription' => $apprenant->inscriptionActive,
            'modules' => Module::with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')])
                ->orderBy('created_at')->get(),
        ]);
    }

    public function store(InscriptionRequest $request, Apprenant $apprenant)
    {
        $data = $request->validated();
        $active = $apprenant->inscriptionActive;

        if ($active) {
            $inscription = $this->inscription_service->ajouterParcours($active, $data['parcours']);
            $message = 'Parcours ajouté(s) à l\'inscription.';
        } else {
            $inscription = $this->inscription_service->creer(
                $apprenant,
                $data['parcours'],
                (int) ($data['acompte'] ?? 0),
                ModePaiement::tryFrom((string) ($data['mode_paiement'] ?? '')) ?? ModePaiement::ESPECE,
            );
            $message = 'Nouvelle inscription enregistrée.';
        }

        return redirect()->route('versement.index', $inscription)->with('success', $message);
    }
}
