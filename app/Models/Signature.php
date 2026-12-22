<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Signature extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array { return ['signee_le' => 'datetime']; }
    public function tirage() { return $this->belongsTo(Tirage::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function peutSigner(User $user): bool
    {
        return $this->user_id === $user->id
            && $this->statut === 'en_attente'
            && ! static::where('tirage_id', $this->tirage_id)
                ->where('ordre', '<', $this->ordre)
                ->whereNotIn('statut', ['signee', 'approuvee'])
                ->exists();
    }
}
