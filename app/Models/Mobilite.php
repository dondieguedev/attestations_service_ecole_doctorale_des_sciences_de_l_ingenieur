<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mobilite extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['date_inscription' => 'date', 'date_debut' => 'date', 'date_fin' => 'date']; }
    public function etudiant() { return $this->belongsTo(Etudiant::class); }
    public function attestation() { return $this->hasOne(Attestation::class); }
}
