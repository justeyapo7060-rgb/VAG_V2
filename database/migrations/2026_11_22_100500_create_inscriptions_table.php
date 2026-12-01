<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Une inscription regroupe les parcours choisis par un apprenant (table inscription_parcours).
     * Un apprenant peut en avoir plusieurs dans le temps, une seule active à la fois (règle du service).
     */
    public function up(): void
    {
        Schema::create('inscriptions', function (Blueprint $table) {
            $table->uuid('id_inscription')->primary();

            $table->foreignUuid('id_apprenant')
                ->constrained('apprenants', 'id_apprenant')
                ->cascadeOnDelete();

            // Somme des prix des lignes : stockée, recalculée par le service à chaque changement de lignes.
            $table->unsignedBigInteger('montant_total')->default(0);

            // Résumé recalculé des lignes : pending | processing | completed | archived
            $table->string('statut', 30)->default('pending');

            $table->date('date_inscription');

            $table->timestamps();

            $table->index(['id_apprenant', 'statut']);
        });

        Schema::create('inscription_parcours', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('id_inscription')
                ->constrained('inscriptions', 'id_inscription')
                ->cascadeOnDelete();

            // Un parcours utilisé par une ligne ne peut pas être supprimé.
            $table->foreignUuid('id_parcours')
                ->constrained('parcours', 'id_parcours')
                ->restrictOnDelete();

            // Nullable tant que la ligne n'est pas affectée à une cohorte.
            $table->foreignUuid('id_cohorte')
                ->nullable()
                ->constrained('cohortes', 'id_cohorte')
                ->nullOnDelete();

            // Prix copié du parcours à l'ajout de la ligne : une modification ultérieure du parcours ne l'affecte pas.
            $table->unsignedInteger('prix');

            // date_debut de la cohorte + duree_mois x 30 jours, fixée quand la ligne est affectée à une cohorte
            // (null tant qu'elle n'en a pas, ou si elle est retirée de sa cohorte).
            $table->date('date_limite_paiement')->nullable();

            // pending | processing | completed | archived
            $table->string('statut', 30)->default('pending');

            $table->timestamps();

            // Pas d'unicité (inscription, parcours) en base : un redoublement après "completed" reste possible.
            $table->index(['id_parcours', 'statut']);
            $table->index('id_cohorte');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inscription_parcours');
        Schema::dropIfExists('inscriptions');
    }
};
