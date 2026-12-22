<x-guest-layout>
    <div class="mb-7">
        <p class="text-sm font-semibold text-[#388E24]">Activation du compte</p>
        <h1 class="mt-1 text-3xl font-semibold text-gray-950">Définir mon mot de passe</h1>
        <p class="mt-2 text-sm text-gray-500">Utilisez le code d’activation reçu sur votre adresse e-mail ED-SDI.</p>
    </div>

    <x-auth-session-status class="mb-5" :status="session('status')" />

    <form method="POST" action="{{ route('account.activate') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="mb-2 block text-sm font-semibold text-gray-700">Adresse e-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"
                class="block w-full rounded-md border border-gray-300 px-3.5 py-3 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="code" class="mb-2 block text-sm font-semibold text-gray-700">Code d’activation</label>
            <input id="code" type="text" name="code" value="{{ old('code') }}" required maxlength="20" autocomplete="one-time-code"
                class="block w-full rounded-md border border-gray-300 px-3.5 py-3 text-sm uppercase outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20"
                placeholder="ED-SDI-XXXXXXXX">
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="mb-2 block text-sm font-semibold text-gray-700">Mot de passe</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="block w-full rounded-md border border-gray-300 px-3.5 py-3 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20">
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-gray-700">Confirmer le mot de passe</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                class="block w-full rounded-md border border-gray-300 px-3.5 py-3 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20">
        </div>

        <button type="submit" class="flex w-full items-center justify-center rounded-md bg-[#388E24] px-4 py-3 text-sm font-semibold text-white hover:bg-[#2E8B22]">
            Activer mon compte
        </button>
    </form>
</x-guest-layout>
