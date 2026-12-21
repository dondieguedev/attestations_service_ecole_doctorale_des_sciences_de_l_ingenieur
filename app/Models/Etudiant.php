<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Etudiant extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['date_naissance' => 'date']; }
    public function soutenances() { return $this->hasMany(Soutenance::class); }
    public function mobilites() { return $this->hasMany(Mobilite::class); }
}
