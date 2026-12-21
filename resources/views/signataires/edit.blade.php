<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-[#388E24]">Configuration</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-950">Signataires : {{ ucfirst($type) }}</h1>
        </div>
    </x-slot>

    @php($champ = 'mt-2 w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20')
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6">
        <nav class="inline-flex rounded-md border border-[#dfe8dc] bg-white p-1 shadow-sm">
            @foreach (['doctorat', 'master', 'mobilite'] as $tab)
                <a href="{{ route('signataires.edit', $tab) }}" class="rounded px-4 py-2 text-sm font-semibold {{ $tab === $type ? 'bg-[#388E24] text-white' : 'text-gray-600 hover:bg-[#f4f7f2] hover:text-[#388E24]' }}">
                    {{ ucfirst($tab) }}
                </a>
            @endforeach
        </nav>

        @if (session('ok'))
            <p class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif
        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Veuillez corriger les informations suivantes :</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('signataires.update', $type) }}" class="space-y-5">
            @csrf @method('PUT')
            <label class="inline-flex items-center gap-2 rounded-md border border-[#dfe8dc] bg-white px-4 py-3 text-sm font-medium text-gray-700 shadow-sm">
                <input type="checkbox" name="ordre_precis" value="1" @checked(old('ordre_precis', $ordrePrecis)) class="h-4 w-4 rounded border-gray-300 text-[#388E24] focus:ring-[#388E24]">
                Signer dans un ordre précis
            </label>

            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($positions as $position)
                    @php($ligne = $lignes->get($position))
                    <fieldset class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                        <legend class="px-1 text-sm font-semibold text-[#388E24]">{{ ucfirst($position) }}</legend>
                        <label class="block text-sm text-gray-600">Poste
                            <input name="lignes[{{ $position }}][poste]" value="{{ old("lignes.$position.poste", $ligne?->poste) }}" placeholder="Poste" class="{{ $champ }} @error("lignes.$position.poste") border-red-400 @enderror">
                            <x-input-error :messages="$errors->get("lignes.$position.poste")" class="mt-2" />
                        </label>
                        <label class="mt-4 block text-sm text-gray-600">Nom complet
                            <input name="lignes[{{ $position }}][nom_complet]" value="{{ old("lignes.$position.nom_complet", $ligne?->nom_complet) }}" placeholder="Nom complet" class="{{ $champ }} @error("lignes.$position.nom_complet") border-red-400 @enderror">
                            <x-input-error :messages="$errors->get("lignes.$position.nom_complet")" class="mt-2" />
                        </label>
                        <label class="mt-4 block text-sm text-gray-600">Compte
                            <select name="lignes[{{ $position }}][user_id]" class="{{ $champ }} @error("lignes.$position.user_id") border-red-400 @enderror">
                                <option value="">Aucun compte</option>
                                @foreach ($comptes as $compte)
                                    <option value="{{ $compte->id }}" @selected(old("lignes.$position.user_id", $ligne?->user_id) == $compte->id)>{{ $compte->name }} ({{ $compte->email }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get("lignes.$position.user_id")" class="mt-2" />
                        </label>
                        <label class="mt-4 block text-sm text-gray-600">Rang de signature
                            <input type="number" min="1" max="3" name="lignes[{{ $position }}][ordre]" value="{{ old("lignes.$position.ordre", $ligne?->ordre ?? 1) }}" class="{{ $champ }} @error("lignes.$position.ordre") border-red-400 @enderror">
                            <x-input-error :messages="$errors->get("lignes.$position.ordre")" class="mt-2" />
                        </label>
                    </fieldset>
                @endforeach
            </div>
            <div class="flex justify-end">
                <x-primary-button>Enregistrer</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
