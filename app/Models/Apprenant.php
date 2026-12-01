<?php

namespace App\Models;

use App\Enum\InscriptionStatut;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;

class Apprenant extends Model
{
    use HasUuids, Notifiable;

    /** Champs de la fiche qui contiennent un fichier (chemin relatif sur le disque privé). */
    public const FICHIERS = ['photo', 'extrait_naissance', 'carte_identite'];

    protected $primaryKey = 'id_apprenant';

    protected $keyType = 'string';

    protected $fillable = [
        'matricule',
        'nom',
        'prenoms',
        'telephone',
        'email',
        'photo',              // chemins relatifs sur un disque privé
        'extrait_naissance',
        'carte_identite',
    ];

    public function inscriptions()
    {
        return $this->hasMany(Inscription::class, 'id_apprenant', 'id_apprenant');
    }

    /** Inscription active (une seule à la fois, règle garantie par le service). */
    public function inscriptionActive()
    {
        return $this->hasOne(Inscription::class, 'id_apprenant', 'id_apprenant')
            ->whereIn('statut', InscriptionStatut::actifs())
            ->latest('created_at');
    }

    /** Historique de tous les versements de l'apprenant, toutes inscriptions confondues. */
    public function versements()
    {
        return $this->hasManyThrough(
            Versement::class,
            Inscription::class,
            'id_apprenant',    // clé étrangère sur inscriptions
            'id_inscription',  // clé étrangère sur versements
            'id_apprenant',    // clé locale sur apprenants
            'id_inscription'   // clé locale sur inscriptions
        );
    }

    /**
     * Lien temporaire et signé vers un fichier privé (valable 60 minutes par défaut).
     * Les fichiers ne sont jamais dans public/ : seule la route `apprenant.fichier` les sert.
     */
    public function urlFichier(string $champ, int $minutes = 60, bool $telecharger = false): ?string
    {
        if (! in_array($champ, self::FICHIERS, true) || empty($this->{$champ})) {
            return null;
        }

        $parametres = ['apprenant' => $this->getKey(), 'champ' => $champ];

        // Le paramètre fait partie de la signature : on ne peut pas l'ajouter après coup à un lien affichage.
        if ($telecharger) {
            $parametres['telecharger'] = 1;
        }

        return URL::temporarySignedRoute('apprenant.fichier', now()->addMinutes($minutes), $parametres);
    }
}
