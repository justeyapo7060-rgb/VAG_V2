<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parcours', function (Blueprint $table) {
            $table->uuid('id_parcours')->primary();

            // Un module propose plusieurs parcours. Suppression d'un module refusée tant qu'il a des parcours.
            $table->foreignUuid('id_module')
                ->constrained('modules', 'id_module')
                ->restrictOnDelete();

            $table->string('intitule');                    // ex. Cuisine N1
            $table->unsignedSmallInteger('duree_mois');    // durée en mois
            $table->unsignedInteger('prix');               // tarif total, FCFA, entier

            $table->timestamps();

            $table->unique(['id_module', 'intitule']);     // intitulé unique dans un même module
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parcours');
    }
};
