<x-app-layout>
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">

        @if (session('ok'))
            <p class="mb-5 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif

        {{-- Onglets statut --}}
        <div class="mb-5 flex flex-wrap gap-2">
            @foreach (['en_attente' => 'En attente', 'validee' => 'Validées', 'rejetee' => 'Rejetées'] as $val => $lab)
                <a href="{{ route('demandes.index', ['statut' => $val]) }}"
                   class="inline-flex items-center gap-2 rounded-full px-4 py-1.5 text-sm font-semibold transition
                       {{ $statut === $val
                           ? 'bg-[#388E24] text-white'
                           : 'bg-white border border-[#dfe8dc] text-gray-600 hover:border-[#388E24] hover:text-[#388E24]' }}">
                    {{ $lab }}
                    <span class="rounded-full px-1.5 py-0.5 text-xs
                        {{ $statut === $val ? 'bg-white/20 text-white' : 'bg-gray-100 text-gray-500' }}">
                        {{ $compteurs[$val] }}
                    </span>
                </a>
            @endforeach
        </div>

        <div class="overflow-hidden rounded-lg border border-[#dfe8dc] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf1eb] text-left">
                    <thead class="bg-[#f8faf7]">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Matricule</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Bénéficiaire</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Type</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">WhatsApp</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Reçu le</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Statut</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1eb]">
                        @forelse ($liste as $demande)
                            <tr class="hover:bg-[#fbfcfa]">
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-gray-950">{{ $demande->matricule }}</td>
                                <td class="px-5 py-4 text-sm text-gray-700">{{ $demande->nom }} {{ $demande->prenoms }}</td>
                                <td class="px-5 py-4 text-sm capitalize text-gray-700">{{ $demande->type }}</td>
                                <td class="px-5 py-4 text-sm text-gray-700">{{ $demande->whatsapp ?? '-' }}</td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-gray-500">
                                    {{ $demande->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $cls = match($demande->statut) {
                                            'validee'    => 'bg-green-50 text-green-700',
                                            'rejetee'    => 'bg-red-50 text-red-700',
                                            default      => 'bg-amber-50 text-amber-700',
                                        };
                                    @endphp
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $cls }}">
                                        {{ str_replace('_', ' ', $demande->statut) }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <a href="{{ route('demandes.show', $demande) }}"
                                       class="mr-3 text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]">
                                        Voir
                                    </a>
                                    @if ($demande->statut === 'en_attente')
                                        <form method="POST" action="{{ route('demandes.valider', $demande) }}" class="inline">
                                            @csrf
                                            <button type="submit"
                                                class="mr-3 text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]"
                                                onclick="return confirm('Valider et pré-remplir le formulaire d\'attestation ?')">
                                                Valider
                                            </button>
                                        </form>
                                        <button type="button"
                                            onclick="ouvrirRejet('modal-rejet-{{ $demande->id }}')"
                                            class="text-sm font-semibold text-red-600 hover:text-red-800">
                                            Rejeter
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-gray-500">
                                    Aucune demande {{ $statut === 'en_attente' ? 'en attente' : ($statut === 'validee' ? 'validée' : 'rejetée') }}.
                                </td>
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

    {{-- Modals rejet --}}
    @foreach ($liste as $demande)
        @if ($demande->statut === 'en_attente')
            <div id="modal-rejet-{{ $demande->id }}"
                 class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
                 onclick="if(event.target===this) fermerRejet('modal-rejet-{{ $demande->id }}')">
                <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
                    <div class="flex items-center justify-between border-b border-[#edf1eb] px-6 py-4">
                        <h2 class="text-base font-semibold text-gray-950">Rejeter la demande</h2>
                        <button onclick="fermerRejet('modal-rejet-{{ $demande->id }}')"
                                class="text-xl font-bold leading-none text-gray-400 hover:text-gray-600">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('demandes.rejeter', $demande) }}" class="px-6 py-5">
                        @csrf
                        <p class="mb-4 text-sm text-gray-600">
                            Demande de <strong>{{ $demande->nom }} {{ $demande->prenoms }}</strong> ({{ $demande->matricule }})
                        </p>
                        <label class="block text-sm font-semibold text-gray-700">
                            Motif du rejet <span class="text-red-500">*</span>
                            <textarea name="motif_rejet" required rows="3"
                                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-[#388E24] focus:outline-none focus:ring-2 focus:ring-[#388E24]/20"
                                placeholder="Expliquez le motif du rejet..."></textarea>
                        </label>
                        <div class="mt-4 flex justify-end gap-3">
                            <button type="button" onclick="fermerRejet('modal-rejet-{{ $demande->id }}')"
                                class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                                Annuler
                            </button>
                            <button type="submit"
                                class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                Confirmer le rejet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    <script>
        function ouvrirRejet(id) {
            document.getElementById(id).classList.remove('hidden');
            document.getElementById(id).classList.add('flex');
        }
        function fermerRejet(id) {
            document.getElementById(id).classList.add('hidden');
            document.getElementById(id).classList.remove('flex');
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="modal-rejet-"]').forEach(m => {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                });
            }
        });
    </script>
</x-app-layout>
