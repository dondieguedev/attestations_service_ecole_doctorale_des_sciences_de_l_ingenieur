<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\AccountActivationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountActivationController extends Controller
{
    public function create(): View
    {
        return view('auth.activate-account');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'string', 'max:20'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::where('email', $data['email'])->first();
        $code = strtoupper(trim($data['code']));

        if (! $user || $user->activated_at || ! $user->activation_token_hash
            || ! hash_equals($user->activation_token_hash, hash('sha256', $code))
            || ! $user->activation_expires_at
            || $user->activation_expires_at->isPast()) {
            return back()->withInput($request->only('email', 'code'))
                ->withErrors(['code' => 'Le code d’activation est invalide ou expiré.']);
        }

        $user->forceFill([
            'password' => Hash::make($data['password']),
            'activated_at' => now(),
            'activation_token_hash' => null,
            'activation_expires_at' => null,
            'email_verified_at' => now(),
        ])->save();

        return redirect()->route('login')->with('status', 'Votre compte est activé. Vous pouvez maintenant vous connecter.');
    }

    public static function generateCode(User $user): string
    {
        $code = 'ED-SDI-'.strtoupper(Str::random(8));
        $user->forceFill([
            'activated_at'          => null,
            'activation_token_hash' => hash('sha256', $code),
            'activation_expires_at' => now()->addHours(48),
        ])->save();

        $roleLabels = [
            'administrateur'   => 'Administrateur',
            'directeur'        => 'Directeur',
            'directeur_adjoint'=> 'Directeur adjoint',
            'secretaire'       => 'Secretaire',
            'signataire'       => 'Signataire',
        ];
        $role = $user->role instanceof \App\Enums\Role ? $user->role->value : (string) ($user->role ?? 'signataire');
        $roleLabel = $roleLabels[$role] ?? ucfirst(str_replace('_', ' ', $role));

        $activationUrl = route('account.activate', absolute: true);
        $sujet   = 'Activation de votre compte - ED-SDI Attestation Service';
        $contenu = "Bonjour {$user->name},\n\nUn administrateur vous a attribue le role {$roleLabel} sur la plateforme Attestation Service de l'ED-SDI.\n\nVotre code d'activation : {$code}\n\nActivez votre compte ici : {$activationUrl}\n\nCe code expire dans 48 heures.";

        // Envoyer via contact_service (respecte la config canaux)
        try {
            app(\App\Services\ContactNotificationService::class)->envoyer(
                serviceSlug: 'attestations_service',
                email: $user->email,
                whatsapp: $user->whatsapp,
                sujet: $sujet,
                contenu: $contenu,
                userId: $user->id
            );
        } catch (\Exception $e) {
            // Fallback : notification directe
            $user->notify(new AccountActivationNotification($code, $role));
        }

        return $code;
    }
}
