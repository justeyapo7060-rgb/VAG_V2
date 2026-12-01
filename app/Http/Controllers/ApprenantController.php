<?php

namespace App\Http\Controllers;

use App\Enum\InscriptionStatut;
use App\Enum\ModePaiement;
use App\Http\Requests\ApprenantRequest;
use App\Models\Apprenant;
use App\Models\Module;
use App\Service\ApprenantService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;

class ApprenantController extends Controller
{
    public function __construct(protected ApprenantService $apprenant_service)
    {
    }

    public function index(Request $request)
    {
        $query = Apprenant::query();

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('nom', 'LIKE', "%{$search}%")
                    ->orWhere('prenoms', 'LIKE', "%{$search}%")
                    ->orWhere('matricule', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('telephone', 'LIKE', "%{$search}%");
            });
        }

        // Filtre par statut d'inscription (pending, processing, completed, archived).
        if ($request->filled('status') && $request->status !== 'all') {
            $query->whereHas('inscriptions', fn ($q) => $q->where('statut', $request->status));
        }

        // Filtre par parcours : apprenants ayant choisi ce parcours (lignes non archivées, comme dans les diagrammes).
        if ($request->filled('parcours')) {
            $parcoursId = $request->parcours;
            $query->whereHas('inscriptions.lignes', fn ($q) => $q
                ->where('id_parcours', $parcoursId)
                ->where('statut', '!=', InscriptionStatut::ARCHIVED->value));
        }

        $count = (clone $query)->count();

        $apprenants = $query
            ->with('inscriptionActive.lignes.parcours')
            ->orderBy('created_at', 'asc')
            ->paginate(10)
            ->withQueryString();

        $modules = Module::with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')])->orderBy('created_at')->get();

        return view('apprenant.index', compact('apprenants', 'count', 'modules'));
    }

    public function create()
    {
        return view('apprenant.create', [
            'modules' => Module::with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')])
                ->orderBy('created_at')->get(),
            'apprenantCount' => Apprenant::count(),
            'selectedParcours' => collect(old('parcours', []))->map(fn ($id) => (string) $id)->all(),
        ]);
    }

    public function store(ApprenantRequest $request)
    {
        $data = $request->validated();

        $this->apprenant_service->inscrire(
            $data,
            $data['parcours'],
            (int) $data['acompte'],
            ModePaiement::tryFrom((string) ($data['mode_paiement'] ?? '')) ?? ModePaiement::ESPECE,
            Arr::only($request->allFiles(), Apprenant::FICHIERS),
        );

        return redirect()->route('apprenant.index')->with('success', 'Apprenant créé avec succès.');
    }

    public function edit(Apprenant $apprenant)
    {
        $apprenant->load('inscriptionActive.lignes.parcours');

        return view('apprenant.edit', compact('apprenant'));
    }

    public function update(ApprenantRequest $request, Apprenant $apprenant)
    {
        $this->apprenant_service->mettreAJour(
            $request->validated(),
            $apprenant,
            Arr::only($request->allFiles(), Apprenant::FICHIERS),
        );

        return redirect()->route('apprenant.index')->with('success', 'Apprenant modifié avec succès.');
    }

    public function archived(string $id)
    {
        $this->apprenant_service->archiver($id);

        return redirect()->route('apprenant.index')->with('success', 'Inscription de l\'apprenant archivée avec succès.');
    }

    /**
     * Sert un fichier privé (photo, extrait de naissance, carte d'identité).
     * La route exige un lien signé et temporaire (voir Apprenant::urlFichier).
     */
    public function fichier(Request $request, Apprenant $apprenant, string $champ)
    {
        abort_unless(in_array($champ, Apprenant::FICHIERS, true), 404);

        $chemin = $apprenant->{$champ};
        $disque = Storage::disk(ApprenantService::DISQUE);

        abort_unless($chemin && $disque->exists($chemin), 404);

        // ?telecharger=1 (inclus dans la signature) : téléchargement avec un nom lisible, ex. VAG-26-00001-carte-identite.png
        if ($request->boolean('telecharger')) {
            $nom = $apprenant->matricule . '-' . str_replace('_', '-', $champ) . '.' . pathinfo($chemin, PATHINFO_EXTENSION);

            return $disque->download($chemin, $nom, ['X-Content-Type-Options' => 'nosniff']);
        }

        return $disque->response($chemin, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
