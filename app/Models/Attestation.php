<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attestation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['donnees_figees' => 'array', 'date_delivrance' => 'date']; }
    public function soutenance() { return $this->belongsTo(Soutenance::class); }
    public function mobilite() { return $this->belongsTo(Mobilite::class); }
    public function tirages() { return $this->hasMany(Tirage::class); }
}
