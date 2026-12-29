<nav x-data="{ open: false }" class="sticky top-0 z-40 border-b border-[#e1e8de] bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex min-w-0 items-center">
                <a href="{{ url('/') }}" class="flex shrink-0 items-center gap-3">
                    <img src="{{ asset('logo-edsi.png') }}" alt="ED-SDI" class="h-11 w-11 rounded-md object-contain">
                    <div class="hidden sm:block">
                        <p class="text-sm font-semibold text-[#388E24]">ED-SDI</p>
                        <p class="text-base font-semibold text-gray-950">Attestation Service</p>
                    </div>
                </a>

                <div class="hidden sm:ml-8 sm:flex sm:self-stretch">
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center border-b-2 px-3 text-base font-semibold {{ request()->routeIs('dashboard') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">Tableau de bord</a>
                    @can('consulter-attestations')
                        <a href="{{ route('attestations.index') }}" class="inline-flex items-center border-b-2 px-3 text-base font-semibold {{ request()->routeIs('attestations.*') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">Attestations</a>
                    @endcan
                    @can('generer-attestation')
                        <a href="{{ route('demandes.index') }}" class="inline-flex items-center gap-1.5 border-b-2 px-3 text-base font-semibold {{ request()->routeIs('demandes.*') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">
                            Demandes
                            @php $nb = \App\Models\DemandeAttestation::where('statut','en_attente')->count(); @endphp
                            @if ($nb > 0)
                                <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-700">{{ $nb }}</span>
                            @endif
                        </a>
                    @endcan
                    <a href="{{ route('signer.index') }}" class="inline-flex items-center border-b-2 px-3 text-base font-semibold {{ request()->routeIs('signer.*') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">Signer</a>
                    @can('gerer-comptes')
                        <a href="{{ route('comptes.index') }}" class="inline-flex items-center border-b-2 px-3 text-base font-semibold {{ request()->routeIs('comptes.*') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">Comptes</a>
                    @endcan
                    @can('configurer-signataires')
                        <a href="{{ route('signataires.edit') }}" class="inline-flex items-center border-b-2 px-3 text-base font-semibold {{ request()->routeIs('signataires.*') ? 'border-[#388E24] text-[#388E24]' : 'border-transparent text-gray-600 hover:border-[#a7cfa0] hover:text-gray-950' }}">Signataires</a>
                    @endcan
                </div>
            </div>

            <div class="hidden sm:flex sm:items-center sm:gap-2">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-md px-3 py-2 text-base font-semibold text-gray-700 hover:bg-[#f4f7f2]">
                            {{ Auth::user()->name }}
                            <svg class="h-4 w-4 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                        </button>
                    </x-slot>
                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">Profil</x-dropdown-link>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Se déconnecter</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <div class="flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center rounded-md p-2 text-gray-600 hover:bg-[#f4f7f2]" aria-label="Ouvrir le menu">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24"><path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /><path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden border-t border-[#edf1eb] bg-white sm:hidden">
        <div class="space-y-1 px-4 py-3">
            <a href="{{ route('dashboard') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Tableau de bord</a>

            @can('consulter-attestations') <a href="{{ route('attestations.index') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Attestations</a> @endcan
            @can('generer-attestation')
                <a href="{{ route('demandes.index') }}" class="flex items-center justify-between rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">
                    Demandes
                    @php $nb = \App\Models\DemandeAttestation::where('statut','en_attente')->count(); @endphp
                    @if ($nb > 0)
                        <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-xs font-bold text-amber-700">{{ $nb }}</span>
                    @endif
                </a>
            @endcan
            <a href="{{ route('signer.index') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Signer</a>
            @can('gerer-comptes') <a href="{{ route('comptes.index') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Comptes</a> @endcan
            @can('configurer-signataires') <a href="{{ route('signataires.edit') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Signataires</a> @endcan
            <a href="{{ route('profile.edit') }}" class="block rounded-md px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-[#f4f7f2]">Profil</a>
            <form method="POST" action="{{ route('logout') }}" class="px-3 py-2">
                @csrf
                <button type="submit" class="text-sm font-semibold text-red-600">Se déconnecter</button>
            </form>
        </div>
    </div>
</nav>
