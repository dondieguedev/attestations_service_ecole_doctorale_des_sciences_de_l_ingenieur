<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\Signataire;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SignataireController extends Controller
{
    private const POSITIONS = ['gauche', 'milieu', 'droite'];

    public function edit(string $type = 'doctorat')
    {
        $lignes = Signataire::where('type_attestation', $type)->get()->keyBy('position');

        return view('signataires.edit', [
            'type' => $type,
            'positions' => self::POSITIONS,
            'lignes' => $lignes,
            'ordrePrecis' => $lignes->pluck('ordre')->unique()->count() > 1,
            'comptes' => User::where('actif', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, string $type)
    {
        $regles = [];
        foreach (self::POSITIONS as $p) {
            $l = "lignes.$p";
            $regles["$l.poste"] = ['nullable', "required_with:$l.user_id,$l.nom_complet", 'string', 'max:255'];
            $regles["$l.nom_complet"] = ['nullable', "required_with:$l.user_id,$l.poste", 'string', 'max:255'];
            $regles["$l.user_id"] = ['nullable', "required_with:$l.poste,$l.nom_complet",
                Rule::exists('users', 'id')->where('actif', true)->whereNull('deleted_at')];
            $regles["$l.ordre"] = ['nullable', 'integer', 'between:1,3'];
        }
        $lignes = $request->validate($regles)['lignes'] ?? [];
        $precis = $request->boolean('ordre_precis');

        DB::transaction(function () use ($request, $type, $lignes, $precis) {
            Signataire::where('type_attestation', $type)->delete();

            foreach (self::POSITIONS as $p) {
                if (empty($lignes[$p]['user_id'])) {
                    continue;
                }
                Signataire::create([
                    'type_attestation' => $type,
                    'position' => $p,
                    'ordre' => $precis ? ($lignes[$p]['ordre'] ?? 1) : 1,
                    'poste' => $lignes[$p]['poste'],
                    'nom_complet' => $lignes[$p]['nom_complet'],
                    'user_id' => $lignes[$p]['user_id'],
                ]);
            }

            Journal::create(['user_id' => $request->user()->id, 'action' => 'signataires.modifies',
                'details' => ['type' => $type, 'lignes' => $lignes, 'ordre_precis' => $precis]]);
        });

        return back()->with('ok', 'Signataires enregistrés.');
    }
}
