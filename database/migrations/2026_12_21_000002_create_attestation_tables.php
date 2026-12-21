<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('etudiants', function (Blueprint $t) {
            $t->id();
            $t->string('civilite', 10);
            $t->string('nom');
            $t->string('prenoms');
            $t->string('matricule')->nullable()->unique();
            $t->date('date_naissance')->nullable();
            $t->string('lieu_naissance')->nullable();
            $t->string('pays_naissance')->nullable();
            $t->string('photo')->nullable();
            $t->timestamps();
        });

        Schema::create('specialites', function (Blueprint $t) {
            $t->id();
            $t->string('libelle')->unique();
            $t->timestamps();
        });

        Schema::create('actes', function (Blueprint $t) {
            $t->id();
            $t->string('numero')->unique();
            $t->date('date');
            $t->string('objet')->nullable();
            $t->timestamps();
        });

        Schema::create('soutenances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('etudiant_id')->constrained();
            $t->string('niveau', 10); // master | doctorat
            $t->foreignId('specialite_id')->constrained();
            $t->foreignId('acte_id')->nullable()->constrained();
            $t->text('theme');
            $t->date('date_soutenance')->nullable();
            $t->date('date_pv')->nullable();
            $t->string('cote', 5)->nullable();
            $t->timestamps();
            $t->unique(['etudiant_id', 'niveau', 'specialite_id']);
        });

        Schema::create('mobilites', function (Blueprint $t) {
            $t->id();
            $t->foreignId('etudiant_id')->constrained();
            $t->string('annee_academique', 9);
            $t->unsignedTinyInteger('annee_these');
            $t->date('date_inscription');
            $t->string('directeur_nom');
            $t->string('directeur_titre')->nullable();
            $t->foreignId('directeur_user_id')->nullable()->constrained('users');
            $t->string('programme');
            $t->text('projet');
            $t->string('universite');
            $t->string('faculte')->nullable();
            $t->string('departement')->nullable();
            $t->string('centre')->nullable();
            $t->string('pays');
            $t->date('date_debut');
            $t->date('date_fin');
            $t->timestamps();
        });

        Schema::create('signataires', function (Blueprint $t) {
            $t->id();
            $t->string('type_attestation', 10); // doctorat | master | mobilite
            $t->string('position', 10);         // gauche | milieu | droite
            $t->unsignedTinyInteger('ordre')->default(1);
            $t->string('poste');
            $t->string('nom_complet');
            $t->foreignId('user_id')->constrained();
            $t->timestamps();
            $t->unique(['type_attestation', 'position']);
        });

        Schema::create('attestations', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);
            $t->string('numero')->unique();
            $t->foreignId('soutenance_id')->nullable()->unique()->constrained();
            $t->foreignId('mobilite_id')->nullable()->unique()->constrained();
            $t->date('date_delivrance');
            $t->string('numero_rectorat')->nullable();
            $t->json('donnees_figees');
            $t->string('statut', 25)->default('brouillon');
            $t->uuid('code_verification')->unique(); // QR code
            $t->timestamps();
        });

        Schema::create('tirages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('attestation_id')->constrained();
            $t->string('type', 10)->default('original'); // original | duplicata
            $t->text('motif')->nullable();
            $t->string('fichier')->nullable();
            $t->foreignId('user_id')->constrained();
            $t->timestamps();
        });

        Schema::create('signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tirage_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->string('position', 10);
            $t->unsignedTinyInteger('ordre')->default(1);
            $t->string('poste');
            $t->string('nom_complet');
            $t->string('statut', 15)->default('en_attente');
            $t->text('motif_rejet')->nullable();
            $t->timestamp('signee_le')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('empreinte_pdf', 64)->nullable();
            $t->timestamps();
        });

        // Textes réglementaires, durée de validité, format de numérotation
        Schema::create('parametres', function (Blueprint $t) {
            $t->id();
            $t->string('cle')->unique();
            $t->text('valeur');
            $t->timestamps();
        });

        Schema::create('journaux', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('action');
            $t->json('details')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['journaux', 'parametres', 'signatures', 'tirages', 'attestations', 'signataires',
            'mobilites', 'soutenances', 'actes', 'specialites', 'etudiants'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
