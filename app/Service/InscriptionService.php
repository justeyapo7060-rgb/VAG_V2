<?php

namespace App\Service;

use App\Enum\InscriptionStatut;
use App\Enum\ModePaiement;
use App\Models\Apprenant;
use App\Models\Inscription;
use App\Models\InscriptionParcours;
use App\Models\Parcours;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inscriptions : un apprenant a plusieurs inscriptions dans le temps, une seule active à la fois.
 * Une inscription regroupe des lignes (un parcours par ligne) ; montant_total est stocké ici.
 */
class InscriptionService
{
    public function __construct(protected VersementService $versementService)
    {
    }

    /** Crée l'inscription, ses lignes, son total, puis le versement n°1 (acompte obligatoire). */
    public function creer(
        Apprenant $apprenant,
        array $parcoursIds,
        int $acompte,
        ModePaiement $mode = ModePaiement::ESPECE,
        ?string $referenceTransaction = null,
    ): Inscription {
        return DB::transaction(function () use ($apprenant, $parcoursIds, $acompte, $mode, $referenceTransaction) {
            $apprenant = Apprenant::whereKey($apprenant->getKey())->lockForUpdate()->firstOrFail();

            if ($acompte <= 0) {
                throw ValidationException::withMessages([
                    'acompte' => 'L\'acompte à l\'inscription est obligatoire.',
                ]);
            }

            $dejaActive = Inscription::query()
                ->where('id_apprenant', $apprenant->getKey())
                ->actives()
                ->exists();

            if ($dejaActive) {
                throw ValidationException::withMessages([
                    'parcours' => 'Cet apprenant a déjà une inscription active : ajoute-lui des parcours ou termine-la d\'abord.',
                ]);
            }

            $parcours = $this->chargerParcours($parcoursIds);
            $this->verifierDisponibilite($apprenant, $parcours);

            $inscription = Inscription::create([
                'id_apprenant' => $apprenant->getKey(),
                'montant_total' => 0,
                'statut' => InscriptionStatut::PENDING,
                'date_inscription' => today(),
            ]);

            $this->creerLignes($inscription, $parcours);
            $this->recalculerMontantTotal($inscription);

            // Lève une ValidationException (et annule toute l'inscription) si l'acompte dépasse le total.
            $this->versementService->enregistrer($inscription, $acompte, $mode, $referenceTransaction);

            return $inscription->fresh(['lignes.parcours']);
        });
    }

    /**
     * Ajoute des parcours à l'inscription active de l'apprenant. Chaque nouvelle ligne a son propre prix
     * (copié du parcours) ; son échéance est fixée quand elle rejoint une cohorte.
     */
    public function ajouterParcours(Inscription $inscription, array $parcoursIds): Inscription
    {
        return DB::transaction(function () use ($inscription, $parcoursIds) {
            $inscription = Inscription::whereKey($inscription->getKey())->lockForUpdate()->firstOrFail();

            if (! in_array($inscription->statut->value, InscriptionStatut::actifs(), true)) {
                throw ValidationException::withMessages([
                    'parcours' => 'On ne peut ajouter un parcours qu\'à une inscription active.',
                ]);
            }

            $parcours = $this->chargerParcours($parcoursIds);
            $this->verifierDisponibilite($inscription->apprenant, $parcours);

            $this->creerLignes($inscription, $parcours);
            $this->recalculerMontantTotal($inscription);
            $this->recalculerStatut($inscription);

            return $inscription->fresh(['lignes.parcours']);
        });
    }

    /** Somme des prix (figés) des lignes : stockée dans montant_total. */
    public function recalculerMontantTotal(Inscription $inscription): void
    {
        $inscription->update([
            'montant_total' => (int) $inscription->lignes()->sum('prix'),
        ]);
    }

    /**
     * Résumé du statut des lignes :
     * - COMPLETED  : toutes les lignes sont terminées ;
     * - PROCESSING : au moins une ligne est en cours ou terminée alors que d'autres restent à faire ;
     * - PENDING    : aucune ligne n'a encore démarré.
     * Une inscription archivée le reste.
     */
    public function recalculerStatut(Inscription $inscription): void
    {
        if ($inscription->statut === InscriptionStatut::ARCHIVED) {
            return;
        }

        $lignes = $inscription->lignes()->get();

        if ($lignes->isEmpty()) {
            $statut = InscriptionStatut::PENDING;
        } elseif ($lignes->every(fn ($l) => in_array($l->statut, [InscriptionStatut::COMPLETED, InscriptionStatut::ARCHIVED], true))) {
            $statut = InscriptionStatut::COMPLETED;
        } elseif ($lignes->contains(fn ($l) => in_array($l->statut, [InscriptionStatut::PROCESSING, InscriptionStatut::COMPLETED], true))) {
            $statut = InscriptionStatut::PROCESSING;
        } else {
            $statut = InscriptionStatut::PENDING;
        }

        $inscription->update(['statut' => $statut]);
    }

    /** Archive l'inscription et ses lignes non terminées ; l'apprenant pourra en ouvrir une nouvelle. */
    public function archiver(Inscription $inscription): void
    {
        DB::transaction(function () use ($inscription) {
            $inscription->lignes()
                ->whereIn('statut', InscriptionStatut::actifs())
                ->update(['statut' => InscriptionStatut::ARCHIVED->value]);

            $inscription->update(['statut' => InscriptionStatut::ARCHIVED]);
        });
    }

    /** @return Collection<int, Parcours> */
    private function chargerParcours(array $ids): Collection
    {
        $ids = collect($ids)->map(fn ($id) => trim((string) $id))->filter()->unique()->values();

        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['parcours' => 'Sélectionne au moins un parcours.']);
        }

        $parcours = Parcours::whereIn('id_parcours', $ids)->get();
        $manquants = $ids->diff($parcours->modelKeys());

        if ($manquants->isNotEmpty()) {
            throw ValidationException::withMessages([
                'parcours' => 'Parcours introuvable(s) : ' . $manquants->implode(', '),
            ]);
        }

        return $parcours;
    }

    /**
     * Un apprenant ne peut pas reprendre un parcours qu'il suit déjà (ligne en attente ou en cours,
     * dans n'importe laquelle de ses inscriptions). Après "completed", le redoublement est permis.
     */
    private function verifierDisponibilite(Apprenant $apprenant, Collection $parcours): void
    {
        $dejaSuivis = InscriptionParcours::query()
            ->whereIn('id_parcours', $parcours->modelKeys())
            ->whereIn('statut', InscriptionStatut::actifs())
            ->whereHas('inscription', fn ($q) => $q->where('id_apprenant', $apprenant->getKey()))
            ->with('parcours')
            ->get();

        if ($dejaSuivis->isNotEmpty()) {
            throw ValidationException::withMessages([
                'parcours' => 'Parcours déjà suivi et non terminé : '
                    . $dejaSuivis->map(fn ($l) => $l->parcours->intitule)->unique()->implode(', ') . '.',
            ]);
        }
    }

    private function creerLignes(Inscription $inscription, Collection $parcours): void
    {
        foreach ($parcours as $p) {
            InscriptionParcours::create([
                'id_inscription' => $inscription->getKey(),
                'id_parcours' => $p->getKey(),
                'prix' => $p->prix,                                           // prix figé à l'ajout
                // Pas d'échéance avant l'affectation à une cohorte : CohorteService la fixe
                // (date_debut de la cohorte + duree_mois x 30 jours).
                'date_limite_paiement' => null,
                'statut' => InscriptionStatut::PENDING,
            ]);
        }
    }
}
