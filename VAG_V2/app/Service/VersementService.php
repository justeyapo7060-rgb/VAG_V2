<?php

namespace App\Service;

use App\Enum\InscriptionStatut;
use App\Enum\ModePaiement;
use App\Enum\VersementStatut;
use App\Models\Inscription;
use App\Models\Versement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Ex-PaiementService : les versements se rattachent à l'inscription. */
class VersementService
{
    /** Nombre maximal de versements par cycle (acompte inclus). */
    public const MAX_VERSEMENTS = 4;

    /**
     * Enregistre un versement libre.
     *
     * Règles : montant > 0, jamais supérieur au reste à payer, et le 4e versement
     * d'un cycle doit solder exactement le reste. Un nouveau cycle (numérotation 1 à 4)
     * s'ouvre quand l'inscription redevient débitrice après un solde (ajout d'un parcours).
     */
    public function enregistrer(
        Inscription $inscription,
        int $montant,
        ModePaiement $mode = ModePaiement::ESPECE,
        ?string $referenceTransaction = null,
    ): Versement {
        return DB::transaction(function () use ($inscription, $montant, $mode, $referenceTransaction) {
            // Recharge l'inscription pour des calculs à jour (et évite les doubles clics).
            $inscription = Inscription::whereKey($inscription->getKey())->lockForUpdate()->firstOrFail();

            $total = $inscription->montant_total;
            $reste = $total - $inscription->total_paye;

            if ($inscription->statut === InscriptionStatut::ARCHIVED) {
                $this->erreur('Cette inscription est archivée.');
            }
            if ($total <= 0) {
                $this->erreur('Aucun parcours payant n\'est associé à cette inscription.');
            }
            if ($reste <= 0) {
                $this->erreur('Cette inscription est déjà soldée.');
            }
            if ($montant <= 0) {
                $this->erreur('Le montant doit être supérieur à 0.');
            }
            if ($montant > $reste) {
                $this->erreur('Le montant dépasse le reste à payer (' . number_format($reste, 0, ',', ' ') . ' FCFA).');
            }

            [$cycle, $numero] = $this->prochainCycleEtNumero($inscription);

            if ($numero >= self::MAX_VERSEMENTS && $montant !== $reste) {
                $this->erreur('Le dernier versement (n°' . self::MAX_VERSEMENTS . ') doit solder le reste : '
                    . number_format($reste, 0, ',', ' ') . ' FCFA.');
            }

            return Versement::create([
                'id_inscription' => $inscription->getKey(),
                'cycle' => $cycle,
                'numero' => $numero,
                'montant' => $montant,
                'solde' => $montant === $reste,   // ce versement solde l'inscription : il clôt le cycle
                'date_paiement' => now(),
                'mode_paiement' => $mode,
                'reference' => $this->genererReference(),
                'reference_transaction' => $referenceTransaction,
                'statut' => VersementStatut::VALIDE,
            ]);
        });
    }

    /**
     * Tableau de bord des impayés : inscriptions non soldées (hors archivées), avec résumé global.
     * Règle simple : l'échéance d'une inscription est la date limite la plus proche
     * parmi ses lignes non terminées.
     *
     * @return array{lignes: \Illuminate\Support\Collection, resume: array<string,int>}
     */
    public function impayes(?string $cohorteId = null, bool $seulementRetard = false): array
    {
        $query = Inscription::query()
            ->where('statut', '!=', InscriptionStatut::ARCHIVED->value)
            ->with([
                'apprenant',
                'lignes.cohorte',
                'versements' => fn ($q) => $q->where('statut', VersementStatut::VALIDE->value),
            ]);

        if ($cohorteId) {
            $query->whereHas('lignes', fn ($q) => $q->where('id_cohorte', $cohorteId));
        }

        $lignes = $query->get()
            ->map(function (Inscription $i) {
                $total = (int) $i->montant_total;
                $paye = (int) $i->versements->sum('montant');
                $cycle = (int) ($i->versements->max('cycle') ?? 1);

                $limite = $i->lignes
                    ->filter(fn ($l) => in_array($l->statut->value, InscriptionStatut::actifs(), true))
                    ->pluck('date_limite_paiement')
                    ->filter()
                    ->sort()
                    ->first();

                return (object) [
                    'inscription' => $i,
                    'apprenant' => $i->apprenant,
                    'cohortes' => $i->lignes->map(fn ($l) => $l->cohorte?->slug)->filter()->unique()->values(),
                    'total' => $total,
                    'paye' => $paye,
                    'reste' => max(0, $total - $paye),
                    'nb_versements' => $i->versements->where('cycle', $cycle)->count(),
                    'date_limite' => $limite,
                    'en_retard' => $limite !== null && $limite->copy()->endOfDay()->isPast(),
                    'jours_restants' => $limite ? (int) now()->startOfDay()->diffInDays($limite->copy()->startOfDay(), false) : null,
                ];
            })
            ->filter(fn ($l) => $l->total > 0 && $l->reste > 0);

        if ($seulementRetard) {
            $lignes = $lignes->filter(fn ($l) => $l->en_retard);
        }

        // En retard d'abord, puis échéance la plus proche (sans échéance en dernier), puis plus gros reste.
        $lignes = $lignes->sort(fn ($a, $b) => [$b->en_retard, $a->date_limite?->timestamp ?? PHP_INT_MAX, $b->reste]
            <=> [$a->en_retard, $b->date_limite?->timestamp ?? PHP_INT_MAX, $a->reste])->values();

        $retard = $lignes->where('en_retard', true);

        return [
            'lignes' => $lignes,
            'resume' => [
                'nb_non_soldes' => $lignes->count(),
                'reste_total' => (int) $lignes->sum('reste'),
                'nb_en_retard' => $retard->count(),
                'reste_en_retard' => (int) $retard->sum('reste'),
            ],
        ];
    }

    /**
     * @return array{0:int,1:int} [cycle, numero] du prochain versement.
     * Un nouveau cycle s'ouvre quand le dernier versement valide a soldé l'inscription
     * (ou a atteint le 4e numéro) ; sinon on continue le cycle en cours.
     */
    public function prochainCycleEtNumero(Inscription $inscription): array
    {
        $valides = fn () => Versement::query()
            ->where('id_inscription', $inscription->getKey())
            ->where('statut', VersementStatut::VALIDE->value);

        $dernier = $valides()->orderByDesc('cycle')->orderByDesc('numero')->first();

        if (! $dernier) {
            return [1, 1];
        }

        $cycle = (int) $dernier->cycle;
        $nombre = $valides()->where('cycle', $cycle)->count();

        if ($dernier->solde || $nombre >= self::MAX_VERSEMENTS) {
            return [$cycle + 1, 1];
        }

        return [$cycle, $nombre + 1];
    }

    private function genererReference(): string
    {
        do {
            $ref = 'PAY-' . now()->format('ymd') . '-' . strtoupper(Str::random(6));
        } while (Versement::where('reference', $ref)->exists());

        return $ref;
    }

    private function erreur(string $message): never
    {
        throw ValidationException::withMessages(['montant' => $message]);
    }
}
