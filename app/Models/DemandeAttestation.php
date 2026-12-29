<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemandeAttestation extends Model
{
    protected $table = 'demandes_attestation';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['pieces' => 'array'];
    }
}
