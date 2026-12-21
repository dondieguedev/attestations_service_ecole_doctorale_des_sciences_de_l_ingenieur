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
