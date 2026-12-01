<?php

namespace App\Service;

use App\Enum\ModePaiement;
use App\Models\Apprenant;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ApprenantService
{
    /** Disque privé (storage/app), jamais public/. */
    public const DISQUE = 'local';

    public function __construct(protected InscriptionService $inscriptionService)
    {
    }

    /**
     * Crée un apprenant et son inscription (parcours choisis + acompte obligatoire) en une seule transaction.
     * Les fichiers sont facultatifs ; ceux déjà stockés sont supprimés si la transaction échoue.
     *
     * @param  array<string, UploadedFile|null>  $fichiers
     */
    public function inscrire(
        array $data,
        array $parcoursIds,
        int $acompte,
        ModePaiement $mode = ModePaiement::ESPECE,
        array $fichiers = [],
    ): Apprenant {
        $stockes = [];

        try {
            return DB::transaction(function () use ($data, $parcoursIds, $acompte, $mode, $fichiers, &$stockes) {
                $apprenant = $this->creer($data, $fichiers, $stockes);

                $this->inscriptionService->creer($apprenant, $parcoursIds, $acompte, $mode);

                return $apprenant->load('inscriptionActive.lignes.parcours');
            });
        } catch (Throwable $e) {
            Storage::disk(self::DISQUE)->delete($stockes);

            throw $e;
        }
    }

    /** Crée la fiche d'un apprenant (identité + fichiers facultatifs), sans inscription. */
    public function creer(array $data, array $fichiers = [], array &$stockes = []): Apprenant
    {
        $data = $this->normaliser($data);

        if (empty($data['matricule'])) {
            $data['matricule'] = $this->genererMatricule();
        }

        $apprenant = Apprenant::create($data);
        $this->stockerFichiers($apprenant, $fichiers, $stockes);

        return $apprenant;
    }

    /** Met à jour l'identité et remplace les fichiers envoyés (l'ancien fichier est supprimé). */
    public function mettreAJour(array $data, Apprenant $apprenant, array $fichiers = []): Apprenant
    {
        $stockes = [];

        try {
            return DB::transaction(function () use ($apprenant, $data, $fichiers, &$stockes) {
                // Le matricule ne se modifie jamais via le formulaire.
                $donnees = $this->normaliser($data);
                unset($donnees['matricule']);

                $apprenant->update($donnees);
                $this->stockerFichiers($apprenant, $fichiers, $stockes);

                return $apprenant->fresh();
            });
        } catch (ValidationException $e) {
            Storage::disk(self::DISQUE)->delete($stockes);

            throw $e;
        } catch (Throwable $e) {
            Storage::disk(self::DISQUE)->delete($stockes);

            Log::error("Erreur lors de la mise à jour de l'apprenant.", [
                'exception' => $e,
                'id_apprenant' => $apprenant->getKey(),
            ]);

            throw new Exception("Impossible de mettre à jour l'apprenant pour le moment.", 0, $e);
        }
    }

    /** Archive l'inscription active de l'apprenant (il pourra en ouvrir une nouvelle). */
    public function archiver(string $id): void
    {
        $apprenant = Apprenant::find($id);

        if (! $apprenant) {
            throw new Exception('Cet apprenant n\'existe pas.');
        }

        $inscription = $apprenant->inscriptionActive;

        if (! $inscription) {
            throw ValidationException::withMessages([
                'apprenant' => 'Cet apprenant n\'a aucune inscription active à archiver.',
            ]);
        }

        $this->inscriptionService->archiver($inscription);
    }

    /** Apprenants ayant au moins une inscription dans ce statut. */
    public function filtrer(string $statut)
    {
        return Apprenant::whereHas('inscriptions', fn ($q) => $q->where('statut', $statut))->get();
    }

    /**
     * @param  array<string, UploadedFile|null>  $fichiers
     * @param  array<int, string>  $stockes  chemins des fichiers écrits par cet appel (nettoyage en cas d'échec)
     */
    private function stockerFichiers(Apprenant $apprenant, array $fichiers, array &$stockes): void
    {
        $modifie = false;

        foreach (Apprenant::FICHIERS as $champ) {
            $fichier = $fichiers[$champ] ?? null;

            if (! $fichier instanceof UploadedFile) {
                continue;
            }

            $ancien = $apprenant->{$champ};

            // Nom aléatoire généré par store(), disque privé (jamais public/).
            $chemin = $fichier->store("apprenants/{$apprenant->getKey()}", self::DISQUE);
            $stockes[] = $chemin;
            $apprenant->{$champ} = $chemin;
            $modifie = true;

            if ($ancien) {
                Storage::disk(self::DISQUE)->delete($ancien);
            }
        }

        if ($modifie) {
            $apprenant->save();
        }
    }

    private function normaliser(array $data): array
    {
        $data = array_intersect_key($data, array_flip(['nom', 'prenoms', 'telephone', 'email', 'matricule']));

        // Chaîne vide -> null.
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $trimmed = trim($value);
                $data[$key] = $trimmed === '' ? null : $trimmed;
            }
        }

        if (! empty($data['nom'])) {
            $data['nom'] = mb_strtoupper($data['nom'], 'UTF-8');
        }
        if (! empty($data['prenoms'])) {
            $data['prenoms'] = mb_convert_case($data['prenoms'], MB_CASE_TITLE, 'UTF-8');
        }
        if (! empty($data['email'])) {
            $data['email'] = mb_strtolower($data['email'], 'UTF-8');
        }

        return $data;
    }

    private function genererMatricule(): string
    {
        $annee = date('y');

        // Calcul en PHP (portable MySQL / SQLite / PostgreSQL).
        $dernier = (int) Apprenant::where('matricule', 'like', 'VAG-%')
            ->pluck('matricule')
            ->map(fn ($m) => (int) substr($m, -5))
            ->max();

        $suivant = $dernier + 1;

        if ($suivant > 10000) {
            throw new Exception('Tous les codes possibles (10000 maximum) ont été attribués.');
        }

        return 'VAG-' . $annee . '-' . str_pad((string) $suivant, 5, '0', STR_PAD_LEFT);
    }
}
