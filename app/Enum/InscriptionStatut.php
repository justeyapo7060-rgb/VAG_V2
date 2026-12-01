<?php

namespace App\Enum;

/**
 * Statut d'une inscription (résumé recalculé de ses lignes) et d'une ligne inscription_parcours.
 */
enum InscriptionStatut: string
{
    case PENDING = 'pending';
    case PROCESSING = 'processing';
    case COMPLETED = 'completed';
    case ARCHIVED = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'En attente',
            self::PROCESSING => 'En cours',
            self::COMPLETED => 'Terminée',
            self::ARCHIVED => 'Archivée',
        };
    }

    /** Statuts d'une inscription ou d'une ligne encore "vivante" (ni terminée, ni archivée). */
    public static function actifs(): array
    {
        return [self::PENDING->value, self::PROCESSING->value];
    }
}
