<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if (session('ok'))
            <p class="mb-5 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif

        @can('generer-attestation')
            <div class="mb-5 flex justify-end">
                <a href="{{ route('attestations.create') }}" class="rounded-md bg-[#388E24] px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-[#2E8B22]">
                    + Nouvelle attestation
                </a>
            </div>
        @endcan

        <div class="overflow-hidden rounded-lg border border-[#dfe8dc] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf1eb] text-left">
                    <thead class="bg-[#f8faf7]">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Numéro</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Type</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Bénéficiaire</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Document</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1eb]">
                        @forelse ($liste as $attestation)
                            <tr class="hover:bg-[#fbfcfa]">
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-gray-950">{{ $attestation->numero }}</td>
                                <td class="px-5 py-4 text-sm capitalize text-gray-700">{{ $attestation->type }}</td>
                                <td class="px-5 py-4 text-sm text-gray-700">
                                    {{ $attestation->donnees_figees['nom'] ?? '' }} {{ $attestation->donnees_figees['prenoms'] ?? '' }}
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $classesStatut = match ($attestation->statut) {
                                            'signee' => 'bg-green-50 text-green-700',
                                            'rejetee', 'annulee' => 'bg-red-50 text-red-700',
                                            'en_attente_signature' => 'bg-amber-50 text-amber-700',
                                            default => 'bg-gray-100 text-gray-700',
                                        };
                                    @endphp
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $classesStatut }}">
                                        {{ str_replace('_', ' ', $attestation->statut) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    @if ($estGestionnaire)
                                        <a href="{{ route('attestations.edit', $attestation) }}" class="mr-3 text-sm font-semibold text-amber-700 hover:text-amber-800">Modifier</a>
                                        @php
                                            $tirage = $attestation->tirages->last();
                                        @endphp
                                        @if ($tirage && $tirage->fichier)
                                            <a href="{{ route('attestations.pdf', $attestation) }}" class="mr-3 text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]">Télécharger PDF</a>
                                        @endif
                                        @can('supprimer-attestation')
                                            <form method="POST" action="{{ route('attestations.destroy', $attestation) }}" class="inline" onsubmit="return confirm('Supprimer définitivement l\'attestation {{ $attestation->numero }} ? Cette action est irréversible.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-sm font-semibold text-red-600 hover:text-red-800">Supprimer</button>
                                            </form>
                                        @endcan
                                    @else
                                        @php
                                            $maSignature = $attestation->tirages
                                                ->flatMap(fn ($tirage) => $tirage->signatures)
                                                ->firstWhere('user_id', auth()->id());
                                        @endphp
                                        @if ($maSignature)
                                            <a href="{{ route('signer.apercu', $maSignature) }}" target="_blank" class="text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]">Ouvrir le document</a>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-gray-500">Aucune attestation enregistrée.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($liste->hasPages())
                <div class="border-t border-[#edf1eb] px-5 py-4">{{ $liste->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
