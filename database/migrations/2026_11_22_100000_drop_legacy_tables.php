<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Refonte : modules / parcours / inscriptions à lignes / cohortes sans dates / versements.
     * Projet en développement : l'ancienne structure est supprimée, aucune donnée n'est reprise.
     * Utiliser `php artisan migrate:fresh --seed` pour repartir proprement.
     */
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        Schema::dropIfExists('paiements');
        Schema::dropIfExists('inscriptions');   // ancien pivot apprenant <-> formation
        Schema::dropIfExists('apprenants');
        Schema::dropIfExists('cohortes');
        Schema::dropIfExists('vacations');      // la vacation disparaît du système
        Schema::dropIfExists('formations');     // remplacée par modules + parcours

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        // Suppression volontairement irréversible (aucune donnée à restaurer en développement).
    }
};
