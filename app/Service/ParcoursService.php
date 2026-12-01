<?php

namespace App\Service;

use App\Models\Parcours;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Création, modification et suppression des parcours d'un module (saisis à la main). */
class ParcoursService
{
    public function creer(array $data): Parcours
    {
        return DB::transaction(function () use ($data) {
            $data = $this->normaliser($data);
            $this->verifierIntituleUnique($data['id_module'], $data['intitule']);

            return Parcours::create($data);
        });
    }

    /**
     * Les lignes d'inscription existantes gardent leur prix (copié à l'inscription) :
     * modifier le prix ou la durée n'affecte que les futures inscriptions.
     */
    public function mettreAJour(array $data, Parcours $parcours): Parcours
    {
        return DB::transaction(function () use ($data, $parcours) {
            $data = $this->normaliser($data + $parcours->only(['id_module', 'intitule', 'duree_mois', 'prix']));
            $this->verifierIntituleUnique($data['id_module'], $data['intitule'], $parcours->getKey());

            $parcours->update($data);

            return $parcours->fresh();
        });
    }

    /** Suppression refusée si une ligne d'inscription ou une cohorte utilise ce parcours. */
    public function supprimer(Parcours $parcours): void
    {
        if ($parcours->lignes()->exists() || $parcours->cohortes()->exists()) {
            throw ValidationException::withMessages([
                'parcours' => 'Ce parcours est utilisé par des inscriptions ou des cohortes : il ne peut pas être supprimé.',
            ]);
        }

        $parcours->delete();
    }

    private function normaliser(array $data): array
    {
        $data = array_intersect_key($data, array_flip(['id_module', 'intitule', 'duree_mois', 'prix']));

        $data['intitule'] = trim((string) ($data['intitule'] ?? ''));
        $data['duree_mois'] = (int) ($data['duree_mois'] ?? 0);
        $data['prix'] = (int) ($data['prix'] ?? 0);

        if ($data['duree_mois'] <= 0) {
            throw ValidationException::withMessages(['duree_mois' => 'La durée doit être d\'au moins 1 mois.']);
        }
        if ($data['prix'] <= 0) {
            throw ValidationException::withMessages(['prix' => 'Le prix doit être supérieur à 0.']);
        }

        return $data;
    }

    private function verifierIntituleUnique(string $idModule, string $intitule, ?string $ignorerId = null): void
    {
        $existe = Parcours::query()
            ->where('id_module', $idModule)
            ->where('intitule', $intitule)
            ->when($ignorerId, fn ($q) => $q->where('id_parcours', '!=', $ignorerId))
            ->exists();

        if ($existe) {
            throw ValidationException::withMessages([
                'intitule' => 'Ce module a déjà un parcours portant cet intitulé.',
            ]);
        }
    }
}
