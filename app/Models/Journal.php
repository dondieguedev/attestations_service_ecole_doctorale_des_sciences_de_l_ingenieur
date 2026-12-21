<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    protected $guarded = ['id'];

    protected $table = 'journaux';
    protected function casts(): array { return ['details' => 'array']; }
    public function user() { return $this->belongsTo(User::class); }
}
