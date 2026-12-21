<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Soutenance extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['date_soutenance' => 'date', 'date_pv' => 'date']; }
    public function etudiant() { return $this->belongsTo(Etudiant::class); }
    public function specialite() { return $this->belongsTo(Specialite::class); }
    public function acte() { return $this->belongsTo(Acte::class); }
    public function attestation() { return $this->hasOne(Attestation::class); }
}
