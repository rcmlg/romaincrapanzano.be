<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['photos', 'avis', 'produits', 'lieux', 'enseignes'] as $ancienne) {
            Schema::dropIfExists($ancienne);
        }

        Schema::create('projets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nom');
            $table->string('client')->nullable();
            $table->string('categorie', 20)->index();
            $table->string('secteur', 30)->index();
            $table->unsignedTinyInteger('avancement')->default(0);
            $table->json('slug');
            $table->json('accroche')->nullable();
            $table->json('description')->nullable();
            $table->json('role')->nullable();
            $table->json('technologies')->nullable();
            $table->unsignedSmallInteger('annee_debut')->nullable();
            $table->unsignedSmallInteger('annee_fin')->nullable();
            $table->string('lien')->nullable();
            $table->boolean('mis_en_avant')->default(false);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->text('notes_internes')->nullable();
            $table->string('statut', 20)->default('brouillon')->index();
            $table->timestamp('publie_le')->nullable();
            $table->timestamp('images_generees_le')->nullable();
            $table->timestamps();
        });

        Schema::create('photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('projet_id')->constrained('projets')->cascadeOnDelete();
            $table->string('chemin');
            $table->unsignedInteger('largeur')->nullable();
            $table->unsignedInteger('hauteur')->nullable();
            $table->json('alt')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
        Schema::dropIfExists('projets');
    }
};
