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
