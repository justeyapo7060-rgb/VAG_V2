<?php

namespace App\Models;

use App\Enum\InscriptionStatut;
use App\Enum\VersementStatut;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Regroupe les parcours choisis par un apprenant (lignes inscription_parcours).
 * montant_total est STOCKÉ : le service le recalcule à chaque changement de lignes.
 */
class Inscription extends Model
{
    use HasUuids;

    protected $primaryKey = 'id_inscription';

    protected $keyType = 'string';

    protected $fillable = [
        'id_apprenant',
        'montant_total',
        'statut',
        'date_inscription',
    ];

    protected $casts = [
        'montant_total' => 'integer',
        'statut' => InscriptionStatut::class,
        'date_inscription' => 'date',
    ];

    public function apprenant()
    {
        return $this->belongsTo(Apprenant::class, 'id_apprenant', 'id_apprenant');
    }

    public function lignes()
    {
        return $this->hasMany(InscriptionParcours::class, 'id_inscription', 'id_inscription');
    }

    public function versements()
    {
        return $this->hasMany(Versement::class, 'id_inscription', 'id_inscription');
    }

    public function scopeActives($query)
    {
        return $query->whereIn('statut', InscriptionStatut::actifs());
    }

    /** Somme des versements validés. */
    public function getTotalPayeAttribute(): int
    {
        return (int) $this->versements()
            ->where('statut', VersementStatut::VALIDE->value)
            ->sum('montant');
    }

    public function getResteAPayerAttribute(): int
    {
        return max(0, $this->montant_total - $this->total_paye);
    }

    public function getEstSoldeAttribute(): bool
    {
        return $this->montant_total > 0 && $this->reste_a_payer === 0;
    }

    /** Numéro du cycle de versements en cours (1 tant qu'aucun versement valide n'existe). */
    public function getCycleCourantAttribute(): int
    {
        return (int) ($this->versements()
            ->where('statut', VersementStatut::VALIDE->value)
            ->max('cycle') ?? 1);
    }

    /** Nombre de versements validés dans le cycle en cours (maximum 4 par cycle). */
    public function getNombreVersementsAttribute(): int
    {
        return $this->versements()
            ->where('statut', VersementStatut::VALIDE->value)
            ->where('cycle', $this->cycle_courant)
            ->count();
    }

    /** Règle simple : date limite la plus proche parmi les lignes non terminées. */
    public function getDateLimiteAttribute(): ?Carbon
    {
        $date = $this->lignes()
            ->whereIn('statut', InscriptionStatut::actifs())
            ->min('date_limite_paiement');

        return $date ? Carbon::parse($date) : null;
    }

    public function getEstEnRetardAttribute(): bool
    {
        return $this->date_limite !== null
            && $this->reste_a_payer > 0
            && $this->date_limite->copy()->endOfDay()->isPast();
    }
}
