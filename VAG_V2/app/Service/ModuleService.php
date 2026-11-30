<?php

namespace App\Service;

use App\Models\Module;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Ex-FormationService : gestion des modules (Cuisine professionnelle, Pâtisserie professionnelle…). */
class ModuleService
{
    public function creer(array $data): Module
    {
        try {
            return DB::transaction(fn () => Module::create($this->normaliser($data)));
        } catch (Throwable $e) {
            Log::error('Erreur lors de la création du module : ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'data_input' => $data,
            ]);

            throw new Exception('Impossible de créer le module pour le moment. Veuillez réessayer.', 0, $e);
        }
    }

    public function mettreAJour(array $data, Module $module): Module
    {
        try {
            return DB::transaction(function () use ($module, $data) {
                $module->update($this->normaliser($data));

                return $module->fresh();
            });
        } catch (Throwable $e) {
            Log::error('Erreur lors de la mise à jour du module : ' . $e->getMessage(), [
                'id_module' => $module->getKey(),
            ]);

            throw new Exception('Impossible de mettre à jour le module pour le moment.', 0, $e);
        }
    }

    /** Recherche paginée, avec le nombre de parcours de chaque module. */
    public function rechercher(?string $terme = null)
    {
        return Module::query()
            ->withCount('parcours')
            ->when($terme, fn ($q) => $q->where('intitule', 'like', "%{$terme}%"))
            ->orderBy('created_at')
            ->paginate(7)
            ->withQueryString();
    }

    /** Un module qui a des parcours ne peut pas être supprimé. */
    public function supprimer(Module $module): void
    {
        if ($module->parcours()->exists()) {
            throw ValidationException::withMessages([
                'module' => 'Ce module contient des parcours : supprime-les d\'abord.',
            ]);
        }

        $module->delete();
    }

    private function normaliser(array $data): array
    {
        if (isset($data['intitule'])) {
            $data['intitule'] = trim($data['intitule']);
        }
        if (array_key_exists('description', $data) && is_string($data['description'])) {
            $description = trim($data['description']);
            $data['description'] = $description === '' ? null : $description;
        }

        return array_intersect_key($data, array_flip(['intitule', 'description']));
    }
}
