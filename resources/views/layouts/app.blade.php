@php
    $titrePage = match (true) {
        request()->routeIs('dashboard') => 'Tableau de bord',
        request()->routeIs('attestations.create') => 'Nouvelle attestation',
        request()->routeIs('attestations.edit') => 'Modifier l’attestation',
        request()->routeIs('attestations.*') => 'Attestations',
        request()->routeIs('demandes.*') => 'Demandes d\'attestation',
        request()->routeIs('signer.*') => 'Mes attestations',
        request()->routeIs('comptes.*') => 'Gestion des comptes',
        request()->routeIs('signataires.*') => 'Configuration des signataires',
        request()->routeIs('profile.*') => 'Profil utilisateur',
        default => 'Attestation Service',
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $titrePage }} | Attestation Service | Université d’Abomey-Calavi - Ecole Doctorale des Sciences De l'Ingénieur</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="min-h-screen bg-[#f4f7f2] pb-14">
            @include('layouts.navigation')

            <header class="sticky top-16 z-30 border-b border-[#e1e8de] bg-white/95 shadow-sm backdrop-blur">
                <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-4">
                        
                        <div class="flex min-h-16 flex-col justify-center">
                            <p class="text-sm font-semibold text-[#388E24]">ED-SDI · Attestation Service</p>
                            <h1 class="mt-1 text-2xl font-semibold text-gray-950">{{ $titrePage }}</h1>
                        </div>
                    </div>
                </div>
            </header>

            <main>
                {{ $slot }}
            </main>

            <footer class="fixed inset-x-0 bottom-0 z-40 border-t border-[#dfe8dc] bg-white">
                <div class="mx-auto flex min-h-14 max-w-7xl items-center justify-center px-4 py-3 sm:justify-between sm:px-6 lg:px-8">
                    <p class="text-sm text-gray-600 sm:text-base">
                        © {{ date('Y') }} Université d’Abomey-Calavi
                    </p>
                    <p class="hidden text-sm text-gray-500 sm:block">
                        Ecole Doctorale des Sciences De l’Ingénieur
                    </p>
                </div>
            </footer>
        </div>
    </body>
</html>
