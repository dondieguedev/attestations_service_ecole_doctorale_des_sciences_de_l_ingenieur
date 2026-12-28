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
            'consulter-attestations' => [Role::Administrateur, Role::Secretaire, Role::Directeur, Role::DirecteurAdjoint, Role::Signataire],
            'annuler-attestation' => [Role::Administrateur, Role::Directeur, Role::DirecteurAdjoint],
            'supprimer-attestation' => [Role::Administrateur, Role::Secretaire],
        ];

        // Pas de Gate::before : même l'administrateur ne signe pas à la place d'un autre.
        foreach ($droits as $droit => $roles) {
            Gate::define($droit, fn (User $user) => $user->actif && $user->aRole(...$roles));
        }
    }
}
