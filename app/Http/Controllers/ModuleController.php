<?php

namespace App\Http\Controllers;

use App\Http\Requests\ModuleRequest;
use App\Models\Module;
use App\Service\ModuleService;
use Illuminate\Http\Request;

/** Ex-FormationController. La page Module liste aussi les parcours et porte le bouton « Ajouter un parcours ». */
class ModuleController extends Controller
{
    public function __construct(protected ModuleService $module_service)
    {
    }

    public function index(Request $request)
    {
        $modules = $this->module_service->rechercher($request->input('search', ''));
        $count = Module::count();

        return view('module.index', compact('modules', 'count'));
    }

    public function create()
    {
        return view('module.create');
    }

    public function store(ModuleRequest $request)
    {
        $this->module_service->creer($request->validated());

        return redirect()->route('module.index')->with('success', 'Module créé avec succès.');
    }

    public function show(Module $module)
    {
        $module->load(['parcours' => fn ($q) => $q->withCount('lignes')->orderBy('duree_mois')->orderBy('prix')]);

        return view('module.show', compact('module'));
    }

    public function edit(Module $module)
    {
        return view('module.edit', compact('module'));
    }

    public function update(ModuleRequest $request, Module $module)
    {
        $this->module_service->mettreAJour($request->validated(), $module);

        return redirect()->route('module.index')->with('success', 'Module modifié avec succès.');
    }

    public function destroy(Module $module)
    {
        $this->module_service->supprimer($module);

        return redirect()->route('module.index')->with('success', 'Module supprimé.');
    }
}
