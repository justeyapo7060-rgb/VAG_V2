<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Remplace `paiements`. Un versement est rattaché à l'inscription (plus à l'apprenant).
     * Le reste à payer = montant_total - somme des versements valides : calculé, jamais stocké.
     * Au plus 4 versements par cycle, le 4e solde le reste. Un versement qui solde l'inscription
     * est marqué `solde` : il clôt le cycle, et le versement suivant (après l'ajout d'un parcours)
     * ouvre un nouveau cycle.
     * Client et motif : à définir plus tard.
     */
    public function up(): void
    {
        Schema::create('versements', function (Blueprint $table) {
            $table->uuid('id_versement')->primary();

            $table->foreignUuid('id_inscription')
                ->constrained('inscriptions', 'id_inscription')
                ->cascadeOnDelete();

            $table->unsignedTinyInteger('cycle')->default(1);
            $table->unsignedTinyInteger('numero');            // 1 à 4 dans le cycle
            $table->unsignedBigInteger('montant');            // FCFA, entier
            $table->boolean('solde')->default(false);         // true si ce versement a soldé l'inscription (clôt le cycle)
            $table->dateTime('date_paiement');
            $table->string('mode_paiement', 30)->default('espece');
            $table->string('reference')->unique();
            $table->string('reference_transaction')->nullable();
            $table->string('statut', 30)->default('valide');

            $table->timestamps();

            $table->index(['id_inscription', 'statut']);
            $table->index(['id_inscription', 'cycle']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versements');
    }
};
