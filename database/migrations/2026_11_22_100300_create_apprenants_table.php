<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apprenants', function (Blueprint $table) {
            $table->uuid('id_apprenant')->primary();

            $table->string('matricule')->unique();         // généré par le service
            $table->string('nom', 255);
            $table->string('prenoms', 255);
            $table->string('telephone', 255);
            $table->string('email')->unique();

            // Fichiers facultatifs : chemins relatifs sur un disque privé (jamais dans public/).
            $table->string('photo')->nullable();
            $table->string('extrait_naissance')->nullable();
            $table->string('carte_identite')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apprenants');
    }
};
