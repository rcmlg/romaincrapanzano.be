<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formulaires', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('slug')->unique();
            $table->string('langue', 5)->default('fr');
            $table->text('description')->nullable();
            $table->string('statut', 16)->default('brouillon')->index();
            $table->boolean('public')->default(true);
            $table->json('champs');
            $table->json('traductions')->nullable();
            $table->json('reglages');
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reponses_formulaire', function (Blueprint $table) {
            $table->id();
            $table->foreignId('formulaire_id')->constrained('formulaires')->cascadeOnDelete();
            $table->string('langue', 5);
            $table->json('donnees');
            $table->string('statut', 16)->default('nouvelle')->index();
            $table->text('notes_internes')->nullable();
            $table->foreignId('traite_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('traite_le')->nullable();
            $table->timestamps();
        });

        Schema::create('banques_questions', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('contenu');
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banque_id')->constrained('banques_questions')->cascadeOnDelete();
            $table->json('contenu');
            $table->unsignedTinyInteger('bonne_reponse');
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        Schema::create('tests', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->json('contenu');
            $table->json('langues');
            $table->unsignedSmallInteger('duree_minutes')->nullable();
            $table->unsignedTinyInteger('essais_max')->default(1);
            $table->unsignedTinyInteger('seuil')->default(70);
            $table->unsignedSmallInteger('nombre_questions')->nullable();
            $table->boolean('melanger')->default(true);
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('banque_test', function (Blueprint $table) {
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->foreignId('banque_id')->constrained('banques_questions')->cascadeOnDelete();
            $table->primary(['test_id', 'banque_id']);
        });

        Schema::create('offres', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('mode', 16)->default('continue');
            $table->string('statut', 16)->default('brouillon')->index();
            $table->string('type', 20);
            $table->foreignId('projet_id')->nullable()->constrained('projets')->nullOnDelete();
            $table->string('employeur')->nullable();
            $table->string('lieu')->nullable();
            $table->string('teletravail', 16)->default('sur_place');
            $table->string('temps', 16)->default('flexible');
            $table->unsignedTinyInteger('heures_semaine')->nullable();
            $table->decimal('salaire_min', 10, 2)->nullable();
            $table->decimal('salaire_max', 10, 2)->nullable();
            $table->string('salaire_periode', 10)->nullable();
            $table->json('langues');
            $table->json('contenu');
            $table->foreignId('formulaire_id')->nullable()->constrained('formulaires')->nullOnDelete();
            $table->unsignedSmallInteger('places')->nullable();
            $table->timestamp('ouvre_le')->nullable();
            $table->timestamp('ferme_le')->nullable();
            $table->unsignedTinyInteger('score_min')->nullable();
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('offre_test', function (Blueprint $table) {
            $table->foreignId('offre_id')->constrained('offres')->cascadeOnDelete();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->unsignedTinyInteger('ordre')->default(0);
            $table->primary(['offre_id', 'test_id']);
        });

        Schema::create('candidats', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->string('nom');
            $table->string('langue', 5);
            $table->string('lien_hash', 64)->nullable()->unique();
            $table->string('code_hash')->nullable();
            $table->timestamp('code_expire_le')->nullable();
            $table->unsignedTinyInteger('code_essais')->default(0);
            $table->timestamps();
        });

        Schema::create('connexions_candidat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidat_id')->constrained('candidats')->cascadeOnDelete();
            $table->string('jeton_hash', 64)->unique();
            $table->timestamp('expire_le')->useCurrent();
            $table->timestamps();
        });

        Schema::create('candidatures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offre_id')->constrained('offres')->cascadeOnDelete();
            $table->foreignId('candidat_id')->constrained('candidats')->cascadeOnDelete();
            $table->foreignId('reponse_id')->nullable()->constrained('reponses_formulaire')->nullOnDelete();
            $table->string('langue', 5);
            $table->string('statut', 16)->default('envoyee')->index();
            $table->foreignId('assignee_a')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->json('details_score')->nullable();
            $table->text('notes_internes')->nullable();
            $table->foreignId('examinee_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('examinee_le')->nullable();
            $table->timestamp('cloturee_le')->nullable()->index();
            $table->timestamp('messages_verrouilles_le')->nullable();
            $table->timestamp('consentement_le')->useCurrent();
            $table->timestamps();
            $table->unique(['offre_id', 'candidat_id']);
        });

        Schema::create('tentatives_test', function (Blueprint $table) {
            $table->id();
            $table->foreignId('test_id')->constrained('tests')->cascadeOnDelete();
            $table->foreignId('candidature_id')->constrained('candidatures')->cascadeOnDelete();
            $table->string('langue', 5);
            $table->json('questions');
            $table->json('reponses')->nullable();
            $table->timestamp('commencee_le')->useCurrent();
            $table->timestamp('expire_le')->nullable();
            $table->timestamp('rendue_le')->nullable()->index();
            $table->boolean('automatique')->default(false);
            $table->unsignedSmallInteger('bonnes')->nullable();
            $table->unsignedSmallInteger('total')->nullable();
            $table->unsignedTinyInteger('pourcentage')->nullable();
            $table->timestamps();
            $table->index(['test_id', 'candidature_id']);
        });

        Schema::create('messages_candidature', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidature_id')->constrained('candidatures')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('du_candidat')->default(false);
            $table->text('contenu');
            $table->timestamp('lu_le')->nullable();
            $table->timestamps();
        });

        Schema::create('reponses_types', function (Blueprint $table) {
            $table->id();
            $table->string('statut', 16)->nullable();
            $table->json('contenu');
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->foreignId('auteur_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['reponses_types', 'messages_candidature', 'tentatives_test', 'candidatures', 'connexions_candidat', 'candidats', 'offre_test', 'offres', 'banque_test', 'tests', 'questions', 'banques_questions', 'reponses_formulaire', 'formulaires'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
