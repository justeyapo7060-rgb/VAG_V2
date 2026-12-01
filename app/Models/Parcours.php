<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Un parcours d'un module (ex. Cuisine N1) : durée en mois et tarif total en FCFA. */
class Parcours extends Model
{
    use HasUuids;

    protected $table = 'parcours';

    protected $primaryKey = 'id_parcours';

    protected $keyType = 'string';

    protected $fillable = [
        'id_module',
        'intitule',
        'duree_mois',
        'prix',
    ];

    protected $casts = [
        'duree_mois' => 'integer',
        'prix' => 'integer',
    ];

    public function module()
    {
        return $this->belongsTo(Module::class, 'id_module', 'id_module');
    }

    public function cohortes()
    {
        return $this->hasMany(Cohorte::class, 'id_parcours', 'id_parcours');
    }

    /** Lignes d'inscription qui ont choisi ce parcours. */
    public function lignes()
    {
        return $this->hasMany(InscriptionParcours::class, 'id_parcours', 'id_parcours');
    }

    /** Durée en jours servant à calculer la date limite de paiement : duree_mois x 30. */
    public function getDureeJoursAttribute(): int
    {
        return $this->duree_mois * 30;
    }
}
