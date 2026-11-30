<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cohorte = groupe de lignes d'inscription au MÊME parcours, avec une période prévue (date_debut -> date_fin).
     * Créée « en_attente » ; elle passe « en_cours » quand elle compte au moins 6 inscrits en attente
     * ET que sa date de début est arrivée (14 au maximum). Si sa date de fin est dépassée sans avoir démarré :
     * « echec ». Elle se termine uniquement avec le bouton « Terminer ».
     */
    public function up(): void
    {
        Schema::create('cohortes', function (Blueprint $table) {
            $table->uuid('id_cohorte')->primary();

            // Parcours assigné dès la création (suppression d'un parcours refusée tant qu'une cohorte l'utilise).
            $table->foreignUuid('id_parcours')
                ->constrained('parcours', 'id_parcours')
                ->restrictOnDelete();

            $table->string('slug');                                  // ex. cuisine-n1-2026-12-01
            $table->date('date_debut');
            $table->date('date_fin');
            $table->string('statut', 30)->default('en_attente');    // en_attente | en_cours | terminee | echec
            $table->dateTime('lancee_le')->nullable();               // moment réel du démarrage
            $table->dateTime('terminee_le')->nullable();
            $table->timestamps();

            $table->index(['statut', 'date_debut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cohortes');
    }
};
