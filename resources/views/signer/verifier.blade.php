<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Vérification d’attestation | ED-SDI</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f2] font-sans text-gray-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-2xl items-center px-4 py-10">
        <section class="w-full rounded-lg border border-[#dfe8dc] bg-white p-6 shadow-sm sm:p-8">
            <div class="flex items-center gap-4 border-b border-[#edf1eb] pb-5">
                <img src="{{ asset('logo-edsi.png') }}" alt="Logo ED-SDI" class="h-16 w-16 rounded-md object-contain">
                <div>
                    <p class="text-sm font-semibold text-[#388E24]">Université d’Abomey-Calavi</p>
                    <p class="mt-1 text-sm font-semibold text-gray-700">Ecole Doctorale des Sciences de l’Ingénieur</p>
                </div>
            </div>

            @php
                $etat = match ($a->statut) {
                    'signee' => ['Authentique et signée', 'border-green-200 bg-green-50 text-green-700'],
                    'annulee' => ['Attestation annulée', 'border-red-200 bg-red-50 text-red-700'],
                    'rejetee' => ['Attestation rejetée', 'border-red-200 bg-red-50 text-red-700'],
                    default => ['En cours de validation', 'border-amber-200 bg-amber-50 text-amber-700'],
                };
            @endphp

            <div class="mt-6">
                <p class="text-sm font-semibold text-[#388E24]">Vérification d’attestation</p>
                <h1 class="mt-1 text-2xl font-semibold text-gray-950">{{ $etat[0] }}</h1>
            </div>

            <div class="mt-5 rounded-md border px-4 py-3 text-sm font-semibold {{ $etat[1] }}">
                {{ $etat[0] }}
            </div>

            <dl class="mt-6 grid gap-4 border-t border-[#edf1eb] pt-5 sm:grid-cols-2">
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Numéro</dt><dd class="mt-1 font-semibold text-gray-950">{{ $a->numero }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Type</dt><dd class="mt-1 font-semibold capitalize text-gray-950">{{ $a->type }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Titulaire</dt><dd class="mt-1 font-semibold text-gray-950">{{ $a->donnees_figees['nom'] ?? '' }} {{ $a->donnees_figees['prenoms'] ?? '' }}</dd></div>
                <div><dt class="text-xs font-semibold uppercase text-gray-500">Délivrée le</dt><dd class="mt-1 font-semibold text-gray-950">{{ $a->date_delivrance->format('d/m/Y') }}</dd></div>
            </dl>
        </section>
    </main>
</body>
</html>
