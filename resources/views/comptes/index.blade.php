<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-[#388E24]">Administration</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-950">Gestion des comptes</h1>
        </div>
    </x-slot>

    @php($champ = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20')
    <div class="mx-auto max-w-5xl space-y-4 px-4 py-8 sm:px-6">
        @if (session('ok'))
            <p class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif
        @foreach ($errors->all() as $error)
            <p class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</p>
        @endforeach

        @if (session('activation_code'))
            <div class="rounded-md border border-green-200 bg-green-50 px-4 py-4 text-sm text-green-800">
                <p class="font-semibold">Code d’activation pour {{ session('activation_email') }}</p>
                <p class="mt-1 font-mono text-base font-bold tracking-wide">{{ session('activation_code') }}</p>
            </div>
        @endif

        @foreach ($comptes->prepend(null) as $compte)
            <details class="rounded-lg border border-[#dfe8dc] bg-white shadow-sm" @if(!$compte) open @endif>
                <summary class="cursor-pointer list-none px-5 py-4 text-sm font-semibold text-gray-800">
                    {{ $compte ? "$compte->name ($compte->email), {$compte->role->value}".($compte->actif ? '' : ', désactivé') : 'Nouveau compte' }}
                </summary>
                <div class="border-t border-[#edf1eb] px-5 py-5">
                    <form method="POST" action="{{ $compte ? route('comptes.update', $compte) : route('comptes.store') }}" class="grid gap-4 md:grid-cols-2">
                        @csrf @if($compte) @method('PUT') @endif
                        <input name="name" value="{{ $compte?->name }}" placeholder="Nom complet" required class="{{ $champ }}">
                        <input name="email" type="email" value="{{ $compte?->email }}" placeholder="E-mail" required class="{{ $champ }}">
                        <select name="role" class="{{ $champ }}">
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(($compte?->role->value ?? 'secretaire') === $role->value)>{{ $role->value }}</option>
                            @endforeach
                        </select>
                        @if ($compte)
                            <div class="flex flex-wrap items-center gap-3 rounded-md border border-[#dfe8dc] px-3 py-2.5">
                                <label class="flex items-center gap-2 text-sm text-gray-600">
                                    <input type="checkbox" name="actif" value="1" @checked($compte->actif) class="h-4 w-4 rounded border-gray-300 text-[#388E24] focus:ring-[#388E24]">
                                    Compte actif
                                </label>
                                <span class="text-xs font-semibold {{ $compte->activated_at ? 'text-green-700' : 'text-amber-700' }}">
                                    {{ $compte->activated_at ? 'Mot de passe défini' : 'Activation en attente' }}
                                </span>
                            </div>
                        @else
                            <p class="rounded-md border border-green-200 bg-green-50 px-3 py-2.5 text-sm text-green-800">
                                Le compte restera sans mot de passe jusqu’à son activation par son titulaire.
                            </p>
                        @endif
                        <div class="md:col-span-2 flex justify-end">
                            <x-primary-button>Enregistrer</x-primary-button>
                        </div>
                    </form>
                    @if ($compte)
                        <div class="mt-4 flex flex-wrap justify-end gap-3">
                            @if (! $compte->activated_at)
                                <form method="POST" action="{{ route('comptes.activation.resend', $compte) }}">
                                    @csrf
                                    <button type="submit" class="rounded-md border border-[#388E24] px-4 py-2 text-sm font-semibold text-[#388E24] hover:bg-[#f4f7f2]">
                                        Renvoyer le code
                                    </button>
                                </form>
                            @endif
                            @if (! $compte->is(auth()->user()))
                                <form method="POST" action="{{ route('comptes.destroy', $compte) }}" onsubmit="return confirm('Supprimer ce compte ?')">
                                    @csrf @method('DELETE')
                                    <x-danger-button>Supprimer</x-danger-button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            </details>
        @endforeach
    </div>
</x-app-layout>
