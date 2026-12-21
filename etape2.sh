#!/usr/bin/env bash
# Étape 2 : comptes et signataires. À lancer après etape1.sh, à la racine du projet.
set -euo pipefail
[ -f app/Enums/Role.php ] || { echo "Lancez d'abord etape1.sh, à la racine du projet."; exit 1; }
mkdir -p resources/views/comptes resources/views/signataires

cat > app/Http/Controllers/CompteController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\Signataire;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CompteController extends Controller
{
    public function index()
    {
        return view('comptes.index', ['comptes' => User::orderBy('name')->get(), 'roles' => Role::cases()]);
    }

    public function store(Request $request)
    {
        $compte = User::create($this->valider($request));
        $this->journal($request, 'compte.cree', $compte);

        return back()->with('ok', 'Compte créé.');
    }

    public function update(Request $request, User $compte)
    {
        $data = $this->valider($request, $compte);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($compte->is($request->user()) && (! $data['actif'] || $data['role'] !== Role::Administrateur->value)) {
            return back()->withErrors('Vous ne pouvez pas retirer vos propres droits.');
        }
        if (! $data['actif'] && Signataire::where('user_id', $compte->id)->exists()) {
            return back()->withErrors('Ce compte est signataire : remplacez-le avant de le désactiver.');
        }

        $compte->update($data);
        $this->journal($request, 'compte.modifie', $compte);

        return back()->with('ok', 'Compte mis à jour.');
    }

    public function destroy(Request $request, User $compte)
    {
        if ($compte->is($request->user())) {
            return back()->withErrors('Vous ne pouvez pas supprimer votre propre compte.');
        }
        if (Signataire::where('user_id', $compte->id)->exists()) {
            return back()->withErrors('Ce compte est signataire : remplacez-le avant de le supprimer.');
        }

        $compte->delete();
        $this->journal($request, 'compte.supprime', $compte);

        return back()->with('ok', 'Compte supprimé.');
    }

    private function valider(Request $request, ?User $compte = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($compte)],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => [$compte ? 'nullable' : 'required', Password::defaults()],
        ]);

        return $data + ['actif' => $compte ? $request->boolean('actif') : true];
    }

    private function journal(Request $request, string $action, User $compte): void
    {
        Journal::create(['user_id' => $request->user()->id, 'action' => $action,
            'details' => ['compte' => $compte->id, 'email' => $compte->email, 'role' => $compte->role->value]]);
    }
}
PHP

cat > app/Http/Controllers/SignataireController.php <<'PHP'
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
PHP

cat > routes/gestion.php <<'PHP'
<?php

use App\Http\Controllers\CompteController;
use App\Http\Controllers\SignataireController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'can:gerer-comptes'])->group(function () {
    Route::resource('comptes', CompteController::class)->only(['index', 'store', 'update', 'destroy']);
});

Route::middleware(['auth', 'can:configurer-signataires'])->group(function () {
    $types = 'doctorat|master|mobilite';
    Route::get('signataires/{type?}', [SignataireController::class, 'edit'])->where('type', $types)->name('signataires.edit');
    Route::put('signataires/{type}', [SignataireController::class, 'update'])->where('type', $types)->name('signataires.update');
});
PHP
grep -q "gestion.php" routes/web.php || echo "require __DIR__.'/gestion.php';" >> routes/web.php

cat > resources/views/comptes/index.blade.php <<'BLADE'
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl dark:text-gray-200">Comptes</h2></x-slot>
    @php($champ = 'rounded border-gray-300 dark:bg-gray-900 dark:text-gray-200')
    <div class="max-w-5xl mx-auto p-6 space-y-4 dark:text-gray-200">
        @if (session('ok')) <p class="text-green-600">{{ session('ok') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach

        @foreach ($comptes->prepend(null) as $c)
            <details class="bg-white dark:bg-gray-800 rounded shadow p-4" @if(!$c) open @endif>
                <summary>{{ $c ? "$c->name ($c->email), {$c->role->value}".($c->actif ? '' : ', désactivé') : 'Nouveau compte' }}</summary>
                <form method="POST" action="{{ $c ? route('comptes.update', $c) : route('comptes.store') }}" class="mt-3 flex flex-wrap gap-3 items-center">
                    @csrf @if($c) @method('PUT') @endif
                    <input name="name" value="{{ $c?->name }}" placeholder="Nom complet" required class="{{ $champ }}">
                    <input name="email" type="email" value="{{ $c?->email }}" placeholder="E-mail" required class="{{ $champ }}">
                    <select name="role" class="{{ $champ }}">
                        @foreach ($roles as $r)
                            <option value="{{ $r->value }}" @selected(($c?->role->value ?? 'secretaire') === $r->value)>{{ $r->value }}</option>
                        @endforeach
                    </select>
                    <input name="password" type="password" autocomplete="new-password" placeholder="{{ $c ? 'Nouveau mot de passe' : 'Mot de passe' }}" class="{{ $champ }}">
                    @if ($c) <label><input type="checkbox" name="actif" value="1" @checked($c->actif)> Actif</label> @endif
                    <x-primary-button>Enregistrer</x-primary-button>
                </form>
                @if ($c && ! $c->is(auth()->user()))
                    <form method="POST" action="{{ route('comptes.destroy', $c) }}" class="mt-2" onsubmit="return confirm('Supprimer ce compte ?')">
                        @csrf @method('DELETE')
                        <x-danger-button>Supprimer</x-danger-button>
                    </form>
                @endif
            </details>
        @endforeach
    </div>
</x-app-layout>
BLADE

cat > resources/views/signataires/edit.blade.php <<'BLADE'
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl dark:text-gray-200">Signataires : {{ $type }}</h2></x-slot>
    @php($champ = 'w-full rounded border-gray-300 dark:bg-gray-900 dark:text-gray-200')
    <div class="max-w-5xl mx-auto p-6 space-y-4 dark:text-gray-200">
        <nav class="flex gap-4">
            @foreach (['doctorat', 'master', 'mobilite'] as $t)
                <a class="underline" href="{{ route('signataires.edit', $t) }}">{{ $t }}</a>
            @endforeach
        </nav>
        @if (session('ok')) <p class="text-green-600">{{ session('ok') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach

        <form method="POST" action="{{ route('signataires.update', $type) }}" class="space-y-4">
            @csrf @method('PUT')
            <label><input type="checkbox" name="ordre_precis" value="1" @checked(old('ordre_precis', $ordrePrecis))> Signer dans un ordre précis</label>
            <div class="grid md:grid-cols-3 gap-4">
                @foreach ($positions as $p)
                    @php($l = $lignes->get($p))
                    <fieldset class="bg-white dark:bg-gray-800 rounded shadow p-4 space-y-2">
                        <legend class="font-semibold">{{ ucfirst($p) }}</legend>
                        <input name="lignes[{{ $p }}][poste]" value="{{ old("lignes.$p.poste", $l?->poste) }}" placeholder="Poste" class="{{ $champ }}">
                        <input name="lignes[{{ $p }}][nom_complet]" value="{{ old("lignes.$p.nom_complet", $l?->nom_complet) }}" placeholder="Nom complet" class="{{ $champ }}">
                        <select name="lignes[{{ $p }}][user_id]" class="{{ $champ }}">
                            <option value="">Aucun compte</option>
                            @foreach ($comptes as $c)
                                <option value="{{ $c->id }}" @selected(old("lignes.$p.user_id", $l?->user_id) == $c->id)>{{ $c->name }} ({{ $c->email }})</option>
                            @endforeach
                        </select>
                        <label class="block">Rang de signature
                            <input type="number" min="1" max="3" name="lignes[{{ $p }}][ordre]" value="{{ old("lignes.$p.ordre", $l?->ordre ?? 1) }}" class="{{ $champ }}">
                        </label>
                    </fieldset>
                @endforeach
            </div>
            <x-primary-button>Enregistrer</x-primary-button>
        </form>
    </div>
</x-app-layout>
BLADE

# Liens du menu (ordinateur et mobile)
NAV=resources/views/layouts/navigation.blade.php
if ! grep -q "comptes.index" "$NAV"; then
  awk '
    { print }
    /<\/x-nav-link>/ && !a { a=1; l("x-nav-link") }
    /<\/x-responsive-nav-link>/ && !b { b=1; l("x-responsive-nav-link") }
    function l(t) {
      print "@can(\047gerer-comptes\047) <" t " :href=\"route(\047comptes.index\047)\">Comptes</" t "> @endcan"
      print "@can(\047configurer-signataires\047) <" t " :href=\"route(\047signataires.edit\047)\">Signataires</" t "> @endcan"
    }
  ' "$NAV" > "$NAV.tmp" && mv "$NAV.tmp" "$NAV"
fi

echo "Terminé. Lancez : npm run build && php artisan serve"
