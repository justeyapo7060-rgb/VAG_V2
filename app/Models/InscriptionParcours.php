<?php

namespace App\Models;

use App\Enum\InscriptionStatut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Une ligne = un parcours choisi dans une inscription.
 * Porte sa cohorte, son prix (copié du parcours à l'ajout), son échéance et son statut.
 */
class InscriptionParcours extends Model
{
    use HasUuids;

    protected $table = 'inscription_parcours';

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    protected $fillable = [
        'id_inscription',
        'id_parcours',
        'id_cohorte',
        'prix',
        'date_limite_paiement',
        'statut',
    ];

    protected $casts = [
        'prix' => 'integer',
        'date_limite_paiement' => 'date',
        'statut' => InscriptionStatut::class,
    ];

    public function inscription()
    {
        return $this->belongsTo(Inscription::class, 'id_inscription', 'id_inscription');
    }

    public function parcours()
    {
        return $this->belongsTo(Parcours::class, 'id_parcours', 'id_parcours');
    }

    public function cohorte()
    {
        return $this->belongsTo(Cohorte::class, 'id_cohorte', 'id_cohorte');
    }

    public function scopeActives($query)
    {
        return $query->whereIn('statut', InscriptionStatut::actifs());
    }

    /** Ligne pas encore affectée à une cohorte. */
    public function scopeSansCohorte($query)
    {
        return $query->whereNull('id_cohorte');
    }
}
