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

    public static function generateCode(User $user): string    {
        $code = 'ED-SDI-'.strtoupper(Str::random(8));
        $user->forceFill([
            'activated_at' => null,
            'activation_token_hash' => hash('sha256', $code),
            'activation_expires_at' => now()->addHours(48),
        ])->save();

        $role = $user->role instanceof \App\Enums\Role
            ? $user->role->value
            : (string) ($user->role ?? 'signataire');
        $user->notify(new AccountActivationNotification($code, $role));

        return $code;
    }
}
