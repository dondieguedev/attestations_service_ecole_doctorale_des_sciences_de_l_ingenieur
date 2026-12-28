<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-[#388E24]">Génération</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-950">Nouvelle attestation</h1>
        </div>
    </x-slot>

    @php($champ = 'mt-2 w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20')
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-8 sm:px-6">
        <form class="flex flex-col gap-3 rounded-lg border border-[#dfe8dc] bg-white p-4 shadow-sm sm:flex-row sm:items-end">
            <label class="flex-1 text-sm font-semibold text-gray-700">Type d’attestation
                <select name="type" class="{{ $champ }}" onchange="this.form.submit()">
                    @foreach (['doctorat' => 'Doctorat', 'master' => 'Master', 'mobilite' => 'Mobilité'] as $value => $label)
                        <option value="{{ $value }}" @selected($value === $type)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex-1 text-sm font-semibold text-gray-700">Matricule
                <input name="matricule" value="{{ request('matricule') }}" placeholder="Saisir le matricule" class="{{ $champ }}">
            </label>
            <button type="submit" class="rounded-md border border-[#388E24] px-4 py-2.5 text-sm font-semibold text-[#388E24] hover:bg-[#f4f7f2]">Rechercher</button>
        </form>

        @if (request('matricule'))
            <p class="rounded-md border border-[#dfe8dc] bg-white px-4 py-3 text-sm text-gray-600">
                {{ $trouve ? 'Étudiant trouvé : vérifiez les informations préremplies.' : 'Nouvel étudiant : renseignez les informations ci-dessous.' }}
            </p>
        @endif

        @foreach ($errors->all() as $error)
            <p class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</p>
        @endforeach

        <form method="POST" action="{{ isset($attestation) ? route('attestations.update', $attestation) : route('attestations.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @isset($attestation)
                @method('PUT')
            @endisset
            <input type="hidden" name="type" value="{{ $type }}">

            <fieldset class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                <legend class="px-1 text-sm font-semibold text-[#388E24]">Informations {{ ucfirst($type) }}</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach ($champs as $nom => [$label, $genre, $requis])
                        <label class="text-sm font-semibold text-gray-700">{{ $label }}
                            @if ($genre === 'civilite')
                                <select name="{{ $nom }}" class="{{ $champ }}">
                                    @foreach (['Monsieur', 'Madame'] as $option)
                                        <option @selected(old($nom, $v[$nom] ?? '') === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="{{ $genre }}" name="{{ $nom }}" value="{{ old($nom, $v[$nom] ?? '') }}" @required($requis) class="{{ $champ }}">
                            @endif
                        </label>
                    @endforeach

                    @if ($type !== 'mobilite')
                        <label class="text-sm font-semibold text-gray-700 sm:col-span-2">Photo d’identité
                            <input type="file" name="photo" accept="image/png,image/jpeg" class="mt-2 block w-full rounded-md border border-gray-300 bg-white text-sm file:mr-4 file:border-0 file:bg-[#edf6ea] file:px-4 file:py-2.5 file:font-semibold file:text-[#388E24]">
                        </label>
                    @endif
                </div>
            </fieldset>

            <fieldset class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                <legend class="px-1 text-sm font-semibold text-[#388E24]">Duplicata</legend>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 sm:col-span-2">
                        <input type="checkbox" name="duplicata" value="1" @checked(old('duplicata')) class="h-4 w-4 rounded border-gray-300 text-[#388E24] focus:ring-[#388E24]">
                        Générer un duplicata
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Motif
                        <input name="motif" value="{{ old('motif') }}" placeholder="Motif du duplicata" class="{{ $champ }}">
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Ancien numéro
                        <input name="ancien_numero" value="{{ old('ancien_numero') }}" placeholder="Numéro original hors application" class="{{ $champ }}">
                    </label>
                    <label class="text-sm font-semibold text-gray-700">Ancienne date
                        <input type="date" name="ancienne_date" value="{{ old('ancienne_date') }}" class="{{ $champ }}">
                    </label>
                </div>
            </fieldset>

            <div class="flex justify-end gap-3">
                <a href="{{ route('attestations.index') }}" class="rounded-md border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">Annuler</a>
                <x-primary-button>{{ isset($attestation) ? 'Enregistrer les modifications' : 'Générer l’attestation' }}</x-primary-button>
            </div>
        </form>
    </div>
</x-app-layout>
