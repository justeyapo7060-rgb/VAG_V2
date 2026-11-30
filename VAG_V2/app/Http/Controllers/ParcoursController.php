<?php

namespace App\Http\Controllers;

use App\Http\Requests\ParcoursRequest;
use App\Models\Module;
use App\Models\Parcours;
use App\Service\ParcoursService;
use Illuminate\Http\Request;

class ParcoursController extends Controller
{
    public function __construct(protected ParcoursService $parcours_service)
    {
    }

    /** Formulaire : select du module lié + intitulé, prix, durée en mois. ?module=... présélectionne le module. */
    public function create(Request $request)
    {
        $modules = Module::orderBy('created_at')->get();
        $moduleId = $request->query('module');

        return view('parcours.create', compact('modules', 'moduleId'));
    }

    public function store(ParcoursRequest $request)
    {
        $parcours = $this->parcours_service->creer($request->validated());

        return redirect()
            ->route('module.show', $parcours->id_module)
            ->with('success', 'Parcours « ' . $parcours->intitule . ' » enregistré.');
    }

    public function edit(Parcours $parcours)
    {
        $modules = Module::orderBy('created_at')->get();

        return view('parcours.edit', compact('parcours', 'modules'));
    }

    public function update(ParcoursRequest $request, Parcours $parcours)
    {
        $parcours = $this->parcours_service->mettreAJour($request->validated(), $parcours);

        return redirect()
            ->route('module.show', $parcours->id_module)
            ->with('success', 'Parcours modifié avec succès.');
    }

    public function destroy(Parcours $parcours)
    {
        $idModule = $parcours->id_module;
        $this->parcours_service->supprimer($parcours);

        return redirect()->route('module.show', $idModule)->with('success', 'Parcours supprimé.');
    }
}
