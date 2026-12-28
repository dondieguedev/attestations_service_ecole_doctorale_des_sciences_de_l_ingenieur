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
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Créé par</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1eb]">
                        @forelse ($liste as $attestation)
                            @php
                                $premierTirage = $attestation->tirages->sortBy('created_at')->first();
                                $createur = $premierTirage?->user;
                                $dateCreation = $premierTirage?->created_at?->timezone('Africa/Porto-Novo');
                                $historique = $historiqueParAttestation[$attestation->id] ?? collect();
                            @endphp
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
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-700">
                                    @if ($createur)
                                        <span class="font-medium">{{ $createur->name }}</span>
                                        <br>
                                        <span class="text-xs text-gray-400">{{ $dateCreation?->format('d/m/Y H:i') }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    {{-- Bouton historique --}}
                                    <button
                                        type="button"
                                        onclick="ouvrirHistorique('modal-{{ $attestation->id }}')"
                                        class="mr-3 text-sm font-semibold text-gray-500 hover:text-gray-700"
                                        title="Voir l'historique"
                                    >Historique</button>

                                    @if ($estGestionnaire)
                                        <a href="{{ route('attestations.edit', $attestation) }}" class="mr-3 text-sm font-semibold text-amber-700 hover:text-amber-800">Modifier</a>
                                        @php $dernierTirage = $attestation->tirages->sortByDesc('created_at')->first(); @endphp
                                        @if ($dernierTirage && $dernierTirage->fichier)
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
                                                ->flatMap(fn ($t) => $t->signatures)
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
                                <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-500">Aucune attestation enregistrée.</td>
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

    {{-- Modals historique --}}
    @foreach ($liste as $attestation)
        @php
            $historique = $historiqueParAttestation[$attestation->id] ?? collect();
            $libelles = [
                'attestation.tirage'       => 'Attestation générée',
                'attestation.modification' => 'Attestation modifiée',
                'attestation.suppression'  => 'Attestation supprimée',
                'attestation.annulee'      => 'Attestation annulée',
                'signature.signer'         => 'Signature apposée',
                'signature.rejeter'        => 'Signature rejetée',
            ];
        @endphp
        <div
            id="modal-{{ $attestation->id }}"
            class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
            onclick="if(event.target===this) fermerHistorique('modal-{{ $attestation->id }}')"
        >
            <div class="w-full max-w-lg rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-[#edf1eb] px-6 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-gray-950">Historique</h2>
                        <p class="text-xs text-gray-500">Attestation n° {{ $attestation->numero }}</p>
                    </div>
                    <button onclick="fermerHistorique('modal-{{ $attestation->id }}')" class="text-gray-400 hover:text-gray-600 text-xl font-bold leading-none">&times;</button>
                </div>
                <div class="max-h-96 overflow-y-auto px-6 py-4">
                    @if ($historique->isEmpty())
                        <p class="text-sm text-gray-400 text-center py-6">Aucun événement enregistré.</p>
                    @else
                        <ol class="relative border-l border-[#dfe8dc]">
                            @foreach ($historique as $evt)
                                @php
                                    $icone = match (true) {
                                        str_contains($evt->action, 'suppression') => 'bg-red-100 text-red-600',
                                        str_contains($evt->action, 'rejeter') => 'bg-red-100 text-red-600',
                                        str_contains($evt->action, 'annulee') => 'bg-red-100 text-red-600',
                                        str_contains($evt->action, 'modification') => 'bg-amber-100 text-amber-600',
                                        str_contains($evt->action, 'signer') => 'bg-green-100 text-green-700',
                                        default => 'bg-blue-100 text-blue-700',
                                    };
                                @endphp
                                <li class="mb-5 ml-4">
                                    <div class="absolute -left-1.5 mt-1 h-3 w-3 rounded-full border border-white {{ $icone }}"></div>
                                    <p class="text-sm font-semibold text-gray-900">
                                        {{ $libelles[$evt->action] ?? $evt->action }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ $evt->user?->name ?? 'Système' }}
                                        &middot;
                                        {{ $evt->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i') }}
                                    </p>
                                    @if (!empty($evt->details['motif']))
                                        <p class="mt-1 text-xs italic text-gray-400">{{ $evt->details['motif'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            </div>
        </div>
    @endforeach

    <script>
        function ouvrirHistorique(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function fermerHistorique(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="modal-"]').forEach(function(m) {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                });
            }
        });
    </script>
</x-app-layout>
