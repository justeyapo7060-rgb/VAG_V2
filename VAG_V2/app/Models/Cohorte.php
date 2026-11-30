<?php

namespace App\Models;

use App\Enum\CohorteStatut;
use App\Enum\InscriptionStatut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Groupe de lignes d'inscription au même parcours, avec une période prévue (date_debut -> date_fin).
 * Voir CohorteService pour le cycle de vie : en_attente -> en_cours (6 inscrits + date de début) -> terminee,
 * ou en_attente -> echec (date de fin dépassée sans démarrage).
 */
class Cohorte extends Model
{
    use HasUuids;

    protected $primaryKey = 'id_cohorte';

    protected $keyType = 'string';

    protected $fillable = [
        'id_parcours',
        'slug',
        'date_debut',
        'date_fin',
        'statut',
        'lancee_le',
        'terminee_le',
    ];

    protected $casts = [
        'date_debut' => 'date',
        'date_fin' => 'date',
        'statut' => CohorteStatut::class,
        'lancee_le' => 'datetime',
        'terminee_le' => 'datetime',
    ];

    public function parcours()
    {
        return $this->belongsTo(Parcours::class, 'id_parcours', 'id_parcours');
    }

    public function lignes()
    {
        return $this->hasMany(InscriptionParcours::class, 'id_cohorte', 'id_cohorte');
    }

    /** Effectif : lignes non archivées (calculé par withCount dans les listes, sinon par requête). */
    public function getEffectifAttribute(): int
    {
        return $this->lignes_count
            ?? $this->lignes()->where('statut', '!=', InscriptionStatut::ARCHIVED->value)->count();
    }

    /** Cohorte encore en attente alors que sa date de début est passée (il manque des inscrits). */
    public function getDebutDepasseAttribute(): bool
    {
        return $this->statut === CohorteStatut::EN_ATTENTE && $this->date_debut->lt(today());
    }

    public function getEstOuverteAttribute(): bool
    {
        return in_array($this->statut->value, CohorteStatut::ouvertes(), true);
    }
}
