#!/usr/bin/env bash
# Étape 1 : migrations, modèles, rôles. À lancer UNE fois, à la racine du projet.
set -euo pipefail
[ -f artisan ] || { echo "Lancez ce script à la racine du projet Laravel."; exit 1; }
mkdir -p app/Enums app/Models

cat > app/Enums/Role.php <<'PHP'
<?php

namespace App\Enums;

enum Role: string
{
    case Administrateur = 'administrateur';
    case Directeur = 'directeur';
    case DirecteurAdjoint = 'directeur_adjoint';
    case Secretaire = 'secretaire';
    case Signataire = 'signataire';
}
PHP

cat > database/migrations/2026_12_21_000001_add_role_to_users_table.php <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 30)->default('signataire');
            $t->boolean('actif')->default(true);
            $t->string('signature_image')->nullable();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'actif', 'signature_image', 'deleted_at']));
    }
};
PHP

cat > database/migrations/2026_12_21_000002_create_attestation_tables.php <<'PHP'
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
PHP

# model NOM "corps"
model() {
cat > "app/Models/$1.php" <<PHP
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class $1 extends Model
{
    protected \$guarded = ['id'];
$2
}
PHP
}
rel() { printf '\n    public function %s() { return $this->%s(%s::class); }' "$1" "$2" "$3"; }
casts() { printf '\n    protected function casts(): array { return [%s]; }' "$1"; }

model Etudiant "$(casts "'date_naissance' => 'date'")$(rel soutenances hasMany Soutenance)$(rel mobilites hasMany Mobilite)"
model Specialite ""
model Acte "$(casts "'date' => 'date'")"
model Soutenance "$(casts "'date_soutenance' => 'date', 'date_pv' => 'date'")$(rel etudiant belongsTo Etudiant)$(rel specialite belongsTo Specialite)$(rel acte belongsTo Acte)$(rel attestation hasOne Attestation)"
model Mobilite "$(casts "'date_inscription' => 'date', 'date_debut' => 'date', 'date_fin' => 'date'")$(rel etudiant belongsTo Etudiant)$(rel attestation hasOne Attestation)"
model Signataire "$(rel user belongsTo User)"
model Attestation "$(casts "'donnees_figees' => 'array', 'date_delivrance' => 'date'")$(rel soutenance belongsTo Soutenance)$(rel mobilite belongsTo Mobilite)$(rel tirages hasMany Tirage)"
model Tirage "$(rel attestation belongsTo Attestation)$(rel signatures hasMany Signature)$(rel user belongsTo User)"
model Parametre ""
model Journal "
    protected \$table = 'journaux';$(casts "'details' => 'array'")$(rel user belongsTo User)"
model Signature "$(casts "'signee_le' => 'datetime'")$(rel tirage belongsTo Tirage)$(rel user belongsTo User)

    public function peutSigner(User \$user): bool
    {
        return \$this->user_id === \$user->id
            && \$this->statut === 'en_attente'
            && ! static::where('tirage_id', \$this->tirage_id)
                ->where('ordre', '<', \$this->ordre)
                ->where('statut', '!=', 'signee')
                ->exists();
    }"

cat > app/Models/User.php <<'PHP'
<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = ['name', 'email', 'password', 'role', 'actif', 'signature_image'];

    protected $hidden = ['password', 'remember_token', 'signature_image'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
        ];
    }

    public function aRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
PHP

cat > app/Providers/AppServiceProvider.php <<'PHP'
<?php

namespace App\Providers;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $droits = [
            'gerer-comptes' => [Role::Administrateur],
            'configurer-signataires' => [Role::Administrateur, Role::Secretaire],
            'generer-attestation' => [Role::Administrateur, Role::Secretaire],
            'consulter-attestations' => [Role::Administrateur, Role::Secretaire, Role::Directeur, Role::DirecteurAdjoint],
            'annuler-attestation' => [Role::Administrateur, Role::Directeur, Role::DirecteurAdjoint],
        ];

        // Pas de Gate::before : même l'administrateur ne signe pas à la place d'un autre.
        foreach ($droits as $droit => $roles) {
            Gate::define($droit, fn (User $user) => $user->actif && $user->aRole(...$roles));
        }
    }
}
PHP

cat > database/seeders/DatabaseSeeder.php <<'PHP'
<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $email = $this->command->ask("E-mail de l'administrateur");
        $password = $this->command->secret('Mot de passe (8 caractères minimum)');

        if (strlen((string) $password) < 8) {
            $this->command->error('Mot de passe trop court, aucun compte créé.');
            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            ['name' => 'Administrateur', 'password' => $password, 'role' => Role::Administrateur, 'actif' => true],
        );
    }
}
PHP

# Comptes désactivés refusés, inscription publique et auto-suppression retirées
sed -i "s/\$this->only('email', 'password')/\$this->only('email', 'password') + ['actif' => true]/" app/Http/Requests/Auth/LoginRequest.php
sed -i "/Route::get('register'/,+1d; /Route::post('register'/d" routes/auth.php
sed -i "/Route::delete('\/profile'/d" routes/web.php
sed -i "/delete-user-form/d" resources/views/profile/edit.blade.php
rm -f tests/Feature/Auth/RegistrationTest.php

echo "Terminé. Lancez : php artisan migrate && php artisan db:seed"
