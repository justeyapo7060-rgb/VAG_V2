<?php

namespace App\Service;

use App\Enum\CohorteStatut;
use App\Enum\InscriptionStatut;
use App\Models\Cohorte;
use App\Models\Inscription;
use App\Models\InscriptionParcours;
use App\Models\Module;
use App\Models\Parcours;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Cycle de vie d'une cohorte (groupe de lignes d'inscription au MÊME parcours, 14 au maximum) :
 *
 *  - création : « en_attente », avec son parcours et sa période (date_debut -> date_fin), sans minimum d'inscrits ;
 *  - « en_cours » : dès qu'elle compte 6 inscrits en attente ET que sa date de début est arrivée
 *    (vérifié à chaque ajout d'inscription et chaque jour par `cohortes:actualiser`) ;
 *  - « echec » : date de fin dépassée alors qu'elle n'a jamais démarré (ses lignes sont libérées) ;
 *  - « terminee » : bouton « Terminer », uniquement depuis « en_cours ».
 *
 * L'échéance de paiement d'une ligne = date_debut de la cohorte + duree_mois du parcours x 30 jours.
 */
class CohorteService
{
    public const TAILLE_COHORTE = 14;
    public const TAILLE_MIN_COHORTE = 6;

    public function __construct(protected InscriptionService $inscriptionService)
    {
    }

    /** Crée une cohorte vide « en_attente » : parcours + période (aucun minimum d'inscrits requis). */
    public function creer(array $data): Cohorte
    {
        $parcours = Parcours::find($data['id_parcours'] ?? null);

        if (! $parcours) {
            throw ValidationException::withMessages(['id_parcours' => 'Le parcours sélectionné est introuvable.']);
        }

        $debut = Carbon::parse($data['date_debut'])->startOfDay();
        $fin = Carbon::parse($data['date_fin'])->startOfDay();

        if ($debut->lt(today())) {
            throw ValidationException::withMessages(['date_debut' => 'La date de début ne peut pas être dans le passé.']);
        }
        if ($fin->lte($debut)) {
            throw ValidationException::withMessages(['date_fin' => 'La date de fin doit être postérieure à la date de début.']);
        }

        return Cohorte::create([
            'id_parcours' => $parcours->getKey(),
            'slug' => $this->genererSlug($parcours->intitule, $debut),
            'date_debut' => $debut,
            'date_fin' => $fin,
            'statut' => CohorteStatut::EN_ATTENTE,
        ]);
    }

    /**
     * Données du formulaire de modification. Seule une cohorte « en_attente » est modifiable.
     * Le parcours n'est modifiable que tant que la cohorte ne contient aucune inscription.
     *
     * @return array{cohorte: Cohorte, modules: Collection, nombreInscrits: int, parcoursModifiable: bool}
     */
    public function edit(Cohorte $cohorte): array
    {
        $cohorte->load('parcours.module');
        $this->verifierModifiable($cohorte);

        return [
            'cohorte' => $cohorte,
            'modules' => Module::with(['parcours' => fn ($q) => $q->orderBy('duree_mois')->orderBy('prix')])->orderBy('created_at')->get(),
            'nombreInscrits' => $this->effectif($cohorte),
            'parcoursModifiable' => ! $cohorte->lignes()->exists(),
        ];
    }

    /**
     * Modifie une cohorte « en_attente » : parcours (si elle est vide) et période.
     *  - date de fin : jamais dans le passé, après la date de début ;
     *  - date de début : si elle change, elle ne peut pas être dans le passé (inchangée, elle peut l'être :
     *    on peut ainsi prolonger la période d'une cohorte dont la date de début est dépassée) ;
     *  - si la date de début ou le parcours change, le nom (slug) est régénéré ;
     *  - si la date de début change, l'échéance de paiement des inscrits est recalculée
     *    (date_debut + duree_mois x 30 jours) ;
     *  - la cohorte démarre aussitôt si elle est désormais prête (6 inscrits + date de début arrivée).
     */
    public function update(Cohorte $cohorte, array $data): Cohorte
    {
        return DB::transaction(function () use ($cohorte, $data) {
            $cohorte = Cohorte::with('parcours')->whereKey($cohorte->getKey())->lockForUpdate()->firstOrFail();
            $this->verifierModifiable($cohorte);

            $parcours = Parcours::find($data['id_parcours'] ?? $cohorte->id_parcours);

            if (! $parcours) {
                throw ValidationException::withMessages(['id_parcours' => 'Le parcours sélectionné est introuvable.']);
            }

            $debut = Carbon::parse($data['date_debut'] ?? $cohorte->date_debut)->startOfDay();
            $fin = Carbon::parse($data['date_fin'] ?? $cohorte->date_fin)->startOfDay();

            $debutChange = ! $debut->equalTo($cohorte->date_debut);
            $parcoursChange = $parcours->getKey() !== $cohorte->id_parcours;

            if ($fin->lte($debut)) {
                throw ValidationException::withMessages(['date_fin' => 'La date de fin doit être postérieure à la date de début.']);
            }
            if ($debutChange && $debut->lt(today())) {
                throw ValidationException::withMessages(['date_debut' => 'La nouvelle date de début ne peut pas être dans le passé.']);
            }
            if ($fin->lt(today())) {
                throw ValidationException::withMessages(['date_fin' => 'La date de fin ne peut pas être dans le passé.']);
            }
            if ($parcoursChange && $cohorte->lignes()->exists()) {
                throw ValidationException::withMessages([
                    'id_parcours' => 'Le parcours ne peut plus être changé : la cohorte contient déjà des inscriptions.',
                ]);
            }

            $attributs = [
                'id_parcours' => $parcours->getKey(),
                'date_debut' => $debut,
                'date_fin' => $fin,
            ];

            if ($debutChange || $parcoursChange) {
                $attributs['slug'] = $this->genererSlug($parcours->intitule, $debut, $cohorte->getKey());
            }

            $cohorte->update($attributs);

            if ($debutChange) {
                $cohorte->lignes()
                    ->where('statut', '!=', InscriptionStatut::ARCHIVED->value)
                    ->update(['date_limite_paiement' => $debut->copy()->addDays($parcours->duree_jours)->toDateString()]);
            }

            $this->demarrerSiPret($cohorte);

            return $cohorte->fresh(['parcours']);
        });
    }

    /**
     * Ajoute des lignes à une cohorte « en_attente » ou « en_cours ». Contrôles, dans l'ordre :
     * 1. cohorte ouverte (et période non dépassée) ; 2. place disponible (14 max) ;
     * 3. lignes disponibles (en attente, sans cohorte) ; 4. même parcours que la cohorte.
     * Au moindre échec, rien n'est écrit. Ensuite, la cohorte démarre si elle est prête.
     */
    public function ajouterLignes(Cohorte $cohorte, array $idsLignes): Cohorte
    {
        DB::transaction(function () use ($cohorte, $idsLignes) {
            $cohorte = Cohorte::with('parcours')->whereKey($cohorte->getKey())->lockForUpdate()->firstOrFail();

            if (! $cohorte->est_ouverte) {
                throw ValidationException::withMessages([
                    'lignes' => 'Cette cohorte est « ' . mb_strtolower($cohorte->statut->label()) . ' » : on ne peut plus y ajouter d\'inscriptions.',
                ]);
            }
            if ($cohorte->statut === CohorteStatut::EN_ATTENTE && $cohorte->date_fin->lt(today())) {
                throw ValidationException::withMessages(['lignes' => 'La période de cette cohorte est dépassée.']);
            }

            $ids = $this->nettoyerIds($idsLignes);

            if ($ids->isEmpty()) {
                throw ValidationException::withMessages(['lignes' => 'Sélectionne au moins une inscription.']);
            }

            $places = self::TAILLE_COHORTE - $this->effectif($cohorte);

            if ($places <= 0) {
                throw ValidationException::withMessages(['lignes' => 'Cette cohorte contient déjà ' . self::TAILLE_COHORTE . ' inscriptions.']);
            }
            if ($ids->count() > $places) {
                throw ValidationException::withMessages(['lignes' => "Il ne reste que {$places} place(s) dans cette cohorte."]);
            }

            $lignes = InscriptionParcours::query()
                ->whereIn('id', $ids)
                ->with(['parcours', 'inscription'])
                ->lockForUpdate()
                ->get();

            if ($lignes->count() !== $ids->count()) {
                throw ValidationException::withMessages(['lignes' => 'Certaines inscriptions sélectionnées sont introuvables.']);
            }

            $this->verifierDisponibles($lignes);

            $autres = $lignes->filter(fn ($l) => $l->id_parcours !== $cohorte->id_parcours);
            if ($autres->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'lignes' => 'Cette cohorte suit « ' . $cohorte->parcours->intitule . ' » : '
                        . $autres->map(fn ($l) => $l->parcours->intitule)->unique()->implode(', ') . ' ne correspond pas.',
                ]);
            }

            $this->affecter($cohorte, $lignes);
            $this->demarrerSiPret($cohorte);
        });

        return $cohorte->fresh(['parcours', 'lignes.inscription.apprenant']);
    }

    /** Retire une inscription d'une cohorte, tant que celle-ci n'a pas démarré. */
    public function retirerLigne(Cohorte $cohorte, string $idLigne): void
    {
        DB::transaction(function () use ($cohorte, $idLigne) {
            $cohorte = Cohorte::whereKey($cohorte->getKey())->lockForUpdate()->firstOrFail();

            if ($cohorte->statut !== CohorteStatut::EN_ATTENTE) {
                throw ValidationException::withMessages([
                    'lignes' => 'Cette cohorte a déjà démarré (ou est clôturée) : on n\'en retire plus d\'inscription.',
                ]);
            }

            $ligne = InscriptionParcours::query()
                ->where('id', $idLigne)
                ->where('id_cohorte', $cohorte->getKey())
                ->lockForUpdate()
                ->first();

            if (! $ligne) {
                throw ValidationException::withMessages(['lignes' => 'Cette inscription n\'appartient pas à cette cohorte.']);
            }

            // La ligne reste en attente, sans échéance, et redevient disponible pour une autre cohorte.
            $ligne->update(['id_cohorte' => null, 'date_limite_paiement' => null]);
            $this->recalculerInscriptions([$ligne->id_inscription]);
        });
    }

    /** Supprime une cohorte, uniquement si elle ne contient aucune inscription. */
    public function supprimer(Cohorte $cohorte): void
    {
        DB::transaction(function () use ($cohorte) {
            $cohorte = Cohorte::whereKey($cohorte->getKey())->lockForUpdate()->firstOrFail();

            if ($cohorte->lignes()->exists()) {
                throw ValidationException::withMessages([
                    'cohorte' => 'Cette cohorte contient des inscriptions : retire-les d\'abord (impossible une fois démarrée).',
                ]);
            }

            $cohorte->delete();
        });
    }

    /**
     * Démarre la cohorte si elle est prête : « en_attente », date de début arrivée, période non dépassée
     * et au moins 6 lignes non archivées en attente. Les lignes passent alors « processing ».
     */
    public function demarrerSiPret(Cohorte $cohorte): bool
    {
        return DB::transaction(function () use ($cohorte) {
            $cohorte = Cohorte::whereKey($cohorte->getKey())->lockForUpdate()->first();

            if (! $cohorte || $cohorte->statut !== CohorteStatut::EN_ATTENTE) {
                return false;
            }
            if ($cohorte->date_debut->gt(today()) || $cohorte->date_fin->lt(today())) {
                return false;
            }

            $enAttente = $cohorte->lignes()->where('statut', InscriptionStatut::PENDING->value);

            if ((clone $enAttente)->count() < self::TAILLE_MIN_COHORTE) {
                return false;
            }

            $cohorte->update(['statut' => CohorteStatut::EN_COURS, 'lancee_le' => now()]);

            $idsInscriptions = (clone $enAttente)->pluck('id_inscription')->unique()->all();
            $enAttente->update(['statut' => InscriptionStatut::PROCESSING->value]);
            $this->recalculerInscriptions($idsInscriptions);

            return true;
        });
    }

    /**
     * Traitement quotidien (`cohortes:actualiser`) :
     * 1. échec des cohortes en attente dont la date de fin est dépassée ;
     * 2. démarrage des cohortes en attente dont la date de début est arrivée et qui ont 6 inscrits.
     *
     * @return array{echecs: int, demarrees: int}
     */
    public function actualiser(): array
    {
        $echecs = 0;
        $demarrees = 0;

        Cohorte::query()
            ->where('statut', CohorteStatut::EN_ATTENTE->value)
            ->whereDate('date_fin', '<', today())
            ->lazyById(100, 'id_cohorte')
            ->each(function (Cohorte $c) use (&$echecs) {
                if ($this->marquerEchec($c)) {
                    $echecs++;
                }
            });

        Cohorte::query()
            ->where('statut', CohorteStatut::EN_ATTENTE->value)
            ->whereDate('date_debut', '<=', today())
            ->lazyById(100, 'id_cohorte')
            ->each(function (Cohorte $c) use (&$demarrees) {
                if ($this->demarrerSiPret($c)) {
                    $demarrees++;
                }
            });

        return ['echecs' => $echecs, 'demarrees' => $demarrees];
    }

    /** Cohorte « echec » : ses lignes sont libérées (en attente, sans cohorte ni échéance) pour une autre cohorte. */
    public function marquerEchec(Cohorte $cohorte): bool
    {
        return DB::transaction(function () use ($cohorte) {
            $cohorte = Cohorte::whereKey($cohorte->getKey())->lockForUpdate()->first();

            if (! $cohorte || $cohorte->statut !== CohorteStatut::EN_ATTENTE) {
                return false;
            }

            $cohorte->update(['statut' => CohorteStatut::ECHEC]);

            $idsInscriptions = $cohorte->lignes()->pluck('id_inscription')->unique()->all();
            $cohorte->lignes()->update(['id_cohorte' => null, 'date_limite_paiement' => null]);
            $this->recalculerInscriptions($idsInscriptions);

            return true;
        });
    }

    /** Bouton « Terminer » : uniquement depuis « en_cours ». Les lignes passent « completed ». */
    public function terminer(Cohorte $cohorte): Cohorte
    {
        return DB::transaction(function () use ($cohorte) {
            $cohorte = Cohorte::whereKey($cohorte->getKey())->lockForUpdate()->firstOrFail();

            if ($cohorte->statut !== CohorteStatut::EN_COURS) {
                $message = match ($cohorte->statut) {
                    CohorteStatut::EN_ATTENTE => 'Une cohorte en attente ne peut pas être terminée : elle doit d\'abord démarrer.',
                    CohorteStatut::TERMINEE => 'Cette cohorte est déjà terminée.',
                    CohorteStatut::ECHEC => 'Cette cohorte est en échec : elle n\'a jamais démarré.',
                    default => 'Cette cohorte ne peut pas être terminée.',
                };

                throw ValidationException::withMessages(['cohorte' => $message]);
            }

            $cohorte->update(['statut' => CohorteStatut::TERMINEE, 'terminee_le' => now()]);

            $lignes = $cohorte->lignes()->whereIn('statut', InscriptionStatut::actifs());
            $idsInscriptions = (clone $lignes)->pluck('id_inscription')->unique()->all();
            $lignes->update(['statut' => InscriptionStatut::COMPLETED->value]);
            $this->recalculerInscriptions($idsInscriptions);

            return $cohorte->fresh();
        });
    }

    /** Lignes qu'on peut ajouter à cette cohorte : même parcours, du plus ancien au plus récent. */
    public function lignesAjoutables(Cohorte $cohorte): Collection
    {
        if (! $cohorte->est_ouverte) {
            return collect();
        }

        return $this->lignesEligibles($cohorte->id_parcours);
    }

    /** Lignes en attente d'une cohorte pour ce parcours, triées par created_at croissant (les plus anciennes d'abord). */
    public function lignesEligibles(string $parcoursId): Collection
    {
        return InscriptionParcours::query()
            ->where('id_parcours', $parcoursId)
            ->where('statut', InscriptionStatut::PENDING->value)
            ->whereNull('id_cohorte')
            ->with(['parcours', 'inscription.apprenant'])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    /** Liste paginée (filtres : search sur le slug, statut). */
    public function liste(array $filtres = [])
    {
        return Cohorte::query()
            ->with('parcours.module')
            ->withCount(['lignes as lignes_count' => fn ($q) => $q->where('statut', '!=', InscriptionStatut::ARCHIVED->value)])
            ->when(! empty($filtres['search']), fn ($q) => $q->where('slug', 'like', '%' . $filtres['search'] . '%'))
            ->when(! empty($filtres['statut']), fn ($q) => $q->where('statut', $filtres['statut']))
            ->orderByDesc('date_debut')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();
    }

    /** Lignes non archivées de la cohorte. */
    private function effectif(Cohorte $cohorte): int
    {
        return $cohorte->lignes()->where('statut', '!=', InscriptionStatut::ARCHIVED->value)->count();
    }

    private function verifierModifiable(Cohorte $cohorte): void
    {
        if (! $cohorte->est_modifiable) {
            throw ValidationException::withMessages([
                'cohorte' => 'Seule une cohorte en attente peut être modifiée (celle-ci est « ' . mb_strtolower($cohorte->statut->label()) . ' »).',
            ]);
        }
    }

    private function nettoyerIds(array $ids): Collection
    {
        return collect($ids)->map(fn ($id) => trim((string) $id))->filter()->unique()->values();
    }

    /** Chaque ligne doit être en attente et sans cohorte, et son inscription non archivée. */
    private function verifierDisponibles(Collection $lignes): void
    {
        $indisponibles = $lignes->filter(fn ($l) => $l->statut !== InscriptionStatut::PENDING
            || $l->id_cohorte !== null
            || $l->inscription?->statut === InscriptionStatut::ARCHIVED);

        if ($indisponibles->isNotEmpty()) {
            throw ValidationException::withMessages([
                'lignes' => 'Certaines inscriptions ne sont plus disponibles (déjà en cohorte, terminées ou archivées).',
            ]);
        }
    }

    /**
     * Rattache les lignes à la cohorte et fixe leur échéance : date_debut de la cohorte + duree_mois x 30 jours.
     * Elles restent « pending » tant que la cohorte n'a pas démarré (« processing » si elle est déjà en cours).
     */
    private function affecter(Cohorte $cohorte, Collection $lignes): void
    {
        $echeance = $cohorte->date_debut->copy()->addDays($cohorte->parcours->duree_jours);
        $statut = $cohorte->statut === CohorteStatut::EN_COURS ? InscriptionStatut::PROCESSING : InscriptionStatut::PENDING;

        InscriptionParcours::whereIn('id', $lignes->modelKeys())->update([
            'id_cohorte' => $cohorte->getKey(),
            'date_limite_paiement' => $echeance->toDateString(),
            'statut' => $statut->value,
        ]);

        $this->recalculerInscriptions($lignes->pluck('id_inscription')->unique()->all());
    }

    private function recalculerInscriptions(array $ids): void
    {
        Inscription::whereIn('id_inscription', $ids)->get()
            ->each(fn (Inscription $i) => $this->inscriptionService->recalculerStatut($i));
    }

    private function genererSlug(string $intitule, Carbon $debut, ?string $ignorerId = null): string
    {
        $base = Str::slug($intitule . ' ' . $debut->format('Y-m-d'));   // ex. cuisine-n1-2026-12-01
        $slug = $base;
        $n = 1;

        while (Cohorte::where('slug', $slug)
            ->when($ignorerId, fn ($q) => $q->where('id_cohorte', '!=', $ignorerId))
            ->exists()) {
            $slug = $base . '-' . (++$n);
        }

        return $slug;
    }
}