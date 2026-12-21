<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Journal;
use App\Models\Signataire;
use App\Models\User;
use App\Http\Controllers\Auth\AccountActivationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompteController extends Controller
{
    public function index()
    {
        return view('comptes.index', ['comptes' => User::orderBy('name')->get(), 'roles' => Role::cases()]);
    }

    public function store(Request $request)
    {
        $data = $this->valider($request);
        $data['password'] = Hash::make(Str::random(64));
        $compte = User::create($data);
        $code = AccountActivationController::generateCode($compte);
        $this->journal($request, 'compte.cree', $compte);

        return back()
            ->with('ok', 'Compte créé. Le code d’activation a été envoyé par e-mail.')
            ->with('activation_code', $code)
            ->with('activation_email', $compte->email);
    }

    public function resendActivation(Request $request, User $compte)
    {
        if ($compte->activated_at) {
            return back()->withErrors('Ce compte a déjà été activé.');
        }

        $code = AccountActivationController::generateCode($compte);

        return back()
            ->with('ok', 'Un nouveau code d’activation a été envoyé par e-mail.')
            ->with('activation_code', $code)
            ->with('activation_email', $compte->email);
    }

    public function update(Request $request, User $compte)
    {
        $data = $this->valider($request, $compte);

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
        ]);

        return $data + ['actif' => $compte ? $request->boolean('actif') : true];
    }

    private function journal(Request $request, string $action, User $compte): void
    {
        Journal::create(['user_id' => $request->user()->id, 'action' => $action,
            'details' => ['compte' => $compte->id, 'email' => $compte->email, 'role' => $compte->role->value]]);
    }
}
