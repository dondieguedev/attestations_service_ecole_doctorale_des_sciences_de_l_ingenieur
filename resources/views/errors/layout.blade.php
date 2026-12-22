<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} — {{ $titre }} | Attestation Service</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f2] font-sans text-gray-900 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[minmax(320px,0.82fr)_minmax(480px,1.18fr)]">
        <section class="relative hidden overflow-hidden bg-[#2E8B22] px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="absolute -left-24 top-20 h-72 w-72 rounded-full border-[44px] border-white/10"></div>
            <div class="absolute -bottom-28 right-[-70px] h-80 w-80 rounded-full border-[44px] border-white/10"></div>

            <div class="relative flex items-center gap-4">
                <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="h-20 w-20 rounded-lg bg-white object-contain p-1 shadow-lg">
                <div class="max-w-xs">
                    <p class="text-xs font-semibold uppercase text-white/70">Université d’Abomey-Calavi</p>
                    <p class="mt-1 text-lg font-semibold leading-tight">Ecole Doctorale des Sciences de l’Ingénieur</p>
                </div>
            </div>

            <div class="relative">
                <p class="text-sm font-semibold text-white/70">Plateforme</p>
                <h1 class="mt-3 text-5xl font-semibold leading-tight">Attestation<br>Service</h1>
            </div>

            <p class="relative text-sm text-white/70">© {{ date('Y') }} ED-SDI</p>
        </section>

        <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-10">
            <div class="w-full max-w-lg">
                <div class="mb-7 text-center lg:hidden">
                    <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="mx-auto h-20 w-20 rounded-lg bg-white object-contain p-1 shadow-md">
                    <p class="mt-3 text-sm font-semibold text-[#388E24]">Université d’Abomey-Calavi</p>
                    <p class="mt-1 text-xs font-semibold text-gray-600">Ecole Doctorale des Sciences de l’Ingénieur</p>
                </div>

                <div class="rounded-lg border border-[#dfe8dc] bg-white px-6 py-8 shadow-[0_16px_50px_rgba(46,139,34,0.10)] sm:px-9">
                    <div class="flex items-start gap-5">
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-lg bg-[#edf6ea] text-2xl font-bold text-[#388E24]">
                            {{ $code }}
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-[#388E24]">Erreur {{ $code }}</p>
                            <h2 class="mt-1 text-2xl font-semibold text-gray-950">{{ $titre }}</h2>
                        </div>
                    </div>

                    <p class="mt-6 text-sm leading-6 text-gray-600">{{ $message }}</p>

                    @if (!empty($detail))
                        <div class="mt-5 rounded-md border border-[#dfe8dc] bg-[#f8faf7] px-4 py-3 text-sm text-gray-700">
                            {{ $detail }}
                        </div>
                    @endif

                    <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" onclick="history.length > 1 ? history.back() : (window.location.href='{{ url('/') }}')" class="rounded-md border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Page précédente
                        </button>
                        @auth
                            <a href="{{ route('dashboard') }}" class="rounded-md bg-[#388E24] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#2E8B22]">
                                Tableau de bord
                            </a>
                        @else
                            <a href="{{ url('/') }}" class="rounded-md bg-[#388E24] px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-[#2E8B22]">
                                Retour à l’accueil
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
