<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Attestation Service | Université d’Abomey-Calavi - Ecole Doctorale des Sciences de l'Ingénieur</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <a href="{{ url('/') }}" class="fixed right-4 top-4 z-50 inline-flex items-center gap-2 rounded-md border border-[#dfe8dc] bg-white px-3 py-2 text-sm font-semibold text-[#388E24] shadow-sm transition hover:border-[#388E24] hover:bg-[#f4f7f2] sm:right-6 sm:top-6">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
            Accueil
        </a>

        @if (request()->routeIs('login'))
            <main class="min-h-screen bg-[#f4f7f2]">
                {{ $slot }}
            </main>
        @else
            <main class="grid min-h-screen lg:grid-cols-[minmax(320px,0.82fr)_minmax(480px,1.18fr)]">
                <section class="hidden flex-col justify-between overflow-hidden bg-[#2E8B22] px-12 py-10 text-white lg:flex">
                    <div class="flex items-center gap-4">
                        <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="h-20 w-20 rounded-lg bg-white object-contain p-1 shadow-lg">
                        <div class="max-w-xs">
                            <p class="text-xs font-semibold uppercase text-white/70">Université d’Abomey-Calavi</p>
                            <p class="mt-1 text-lg font-semibold leading-tight">Ecole Doctorale des Sciences de l'Ingénieur</p>
                        </div>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-white/70">Portail numérique</p>
                        <h1 class="mt-3 text-5xl font-semibold">Attestation Service</h1>
                    </div>
                    <p class="text-sm text-white/70">© {{ date('Y') }} ED-SDI</p>
                </section>
                <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-10">
                    <div class="w-full max-w-md">
                        <div class="mb-8 text-center lg:hidden">
                            <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="mx-auto h-24 w-24 rounded-lg bg-white object-contain p-1 shadow-md">
                            <p class="mt-4 text-sm font-semibold text-[#388E24]">Université d’Abomey-Calavi</p>
                            <p class="mt-1 text-xs font-semibold text-gray-600">Ecole Doctorale des Sciences de l'Ingénieur</p>
                        </div>
                        <div class="rounded-lg border border-[#dfe8dc] bg-white px-6 py-8 shadow-[0_16px_50px_rgba(46,139,34,0.10)] sm:px-9">
                            {{ $slot }}
                        </div>
                    </div>
                </section>
            </main>
        @endif
    </body>
</html>
