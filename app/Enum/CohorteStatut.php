<?php

namespace App\Enum;

enum CohorteStatut: string
{
    case EN_ATTENTE = 'en_attente';
    case EN_COURS = 'en_cours';
    case TERMINEE = 'terminee';
    case ECHEC = 'echec';

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_COURS => 'En cours',
            self::TERMINEE => 'Terminée',
            self::ECHEC => 'Échec',
        };
    }

    /** Statuts d'une cohorte qui accepte encore des inscriptions. */
    public static function ouvertes(): array
    {
        return [self::EN_ATTENTE->value, self::EN_COURS->value];
    }
}
