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

    protected $fillable = ['name', 'whatsapp', 'email', 'password', 'role', 'actif', 'signature_image', 'activated_at', 'activation_token_hash', 'activation_expires_at', 'active_session_id'];

    protected $hidden = ['password', 'remember_token', 'signature_image'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
            'activated_at' => 'datetime',
            'activation_expires_at' => 'datetime',
        ];
    }

    public function aRole(Role ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
