<?php

namespace App\Models;

use App\Enum\ModePaiement;
use App\Enum\VersementStatut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Ex-« Paiement » : rattaché à une inscription (plus à l'apprenant). */
class Versement extends Model
{
    use HasUuids;

    protected $primaryKey = 'id_versement';

    protected $keyType = 'string';

    protected $fillable = [
        'id_inscription',
        'cycle',
        'numero',
        'montant',
        'solde',
        'date_paiement',
        'mode_paiement',
        'reference',
        'reference_transaction',
        'statut',
    ];

    protected $casts = [
        'cycle' => 'integer',
        'numero' => 'integer',
        'montant' => 'integer',
        'solde' => 'boolean',
        'date_paiement' => 'datetime',
        'mode_paiement' => ModePaiement::class,
        'statut' => VersementStatut::class,
    ];

    public function inscription()
    {
        return $this->belongsTo(Inscription::class, 'id_inscription', 'id_inscription');
    }
}
