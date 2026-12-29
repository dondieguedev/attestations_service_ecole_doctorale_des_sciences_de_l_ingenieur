<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm font-semibold text-[#388E24]">Espace personnel</p>
                <h1 class="mt-1 text-2xl font-semibold text-gray-950">Tableau de bord</h1>
            </div>
        </div>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <section class="relative overflow-hidden rounded-lg bg-[#2E8B22] px-6 py-8 text-white shadow-sm sm:px-8">
            <div class="absolute -right-16 -top-20 h-48 w-48 rounded-full border-[32px] border-white/10"></div>
            <div class="relative max-w-2xl">
                <p class="text-sm font-semibold text-white/70">Bonjour, {{ Auth::user()->name }}</p>
                <h2 class="mt-2 text-3xl font-semibold">Plateforme Attestation Service</h2>
                <p class="mt-3 text-sm leading-6 text-white/85">
                    Gérez les attestations et les configurations de l'Ecole Doctorale des Sciences De l'Ingénieur, Université d’Abomey-Calavi.
                </p>
            </div>
        </section>

        <section class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @can('consulter-attestations')
                <a href="{{ route('attestations.index') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                    <p class="text-sm font-semibold text-[#388E24]">Dossiers</p>
                    <h3 class="mt-2 text-lg font-semibold text-gray-950">Attestations</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">Consulter, suivre et télécharger les attestations générées.</p>
                </a>
            @endcan

            @can('generer-attestation')
                <a href="{{ route('attestations.create') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                    <p class="text-sm font-semibold text-[#388E24]">Génération</p>
                    <h3 class="mt-2 text-lg font-semibold text-gray-950">Nouvelle attestation</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">Créer un dossier Doctorat, Master ou Mobilité.</p>
                </a>
            @endcan

            @can('generer-attestation')
                <a href="{{ route('demandes.index') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                    <div class="flex items-start justify-between">
                        <p class="text-sm font-semibold text-[#388E24]">Demandes publiques</p>
                        @if ($demandesEnAttente > 0)
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-700">
                                {{ $demandesEnAttente }} en attente
                            </span>
                        @endif
                    </div>
                    <h3 class="mt-2 text-lg font-semibold text-gray-950">Demandes d'attestation</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">Traiter les demandes reçues depuis le site public.</p>
                </a>
            @endcan

            <a href="{{ route('signer.index') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                <p class="text-sm font-semibold text-[#388E24]">Circuit de validation</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950">Signer les attestations</h3>
                <p class="mt-2 text-sm leading-6 text-gray-500">Consulter les documents en attente et apposer votre signature.</p>
            </a>

            @can('gerer-comptes')
                <a href="{{ route('comptes.index') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                    <p class="text-sm font-semibold text-[#388E24]">Administration</p>
                    <h3 class="mt-2 text-lg font-semibold text-gray-950">Gestion des comptes</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">Créer, modifier et gérer les accès utilisateurs.</p>
                </a>
            @endcan

            @can('configurer-signataires')
                <a href="{{ route('signataires.edit') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                    <p class="text-sm font-semibold text-[#388E24]">Configuration</p>
                    <h3 class="mt-2 text-lg font-semibold text-gray-950">Signataires</h3>
                    <p class="mt-2 text-sm leading-6 text-gray-500">Configurer les responsables des attestations.</p>
                </a>
            @endcan

            <a href="{{ route('profile.edit') }}" class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm transition hover:border-[#388E24] hover:shadow-md">
                <p class="text-sm font-semibold text-[#388E24]">Mon compte</p>
                <h3 class="mt-2 text-lg font-semibold text-gray-950">Profil utilisateur</h3>
                <p class="mt-2 text-sm leading-6 text-gray-500">Modifier les informations personnelles et le mot de passe.</p>
            </a>
        </section>
    </div>
</x-app-layout>
