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
