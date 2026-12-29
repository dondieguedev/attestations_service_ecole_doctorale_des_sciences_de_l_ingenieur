<x-app-layout>
    <div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">

        @if (session('ok'))
            <p class="mb-5 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif

        @foreach ($errors->all() as $err)
            <p class="mb-3 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $err }}</p>
        @endforeach

        {{-- En-tête --}}
        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('demandes.index') }}" class="mb-2 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-[#388E24]">
                    ← Retour aux demandes
                </a>
                <h1 class="text-2xl font-semibold text-gray-950">
                    Demande de {{ $demande->nom }} {{ $demande->prenoms }}
                </h1>
                <p class="mt-1 text-sm text-gray-500">
                    Reçue le {{ $demande->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y à H:i') }}
                </p>
            </div>
            @php
                $cls = match($demande->statut) {
                    'validee' => 'bg-green-50 text-green-700',
                    'rejetee' => 'bg-red-50 text-red-700',
                    default   => 'bg-amber-50 text-amber-700',
                };
            @endphp
            <span class="rounded-full px-3 py-1.5 text-sm font-semibold {{ $cls }}">
                {{ str_replace('_', ' ', $demande->statut) }}
            </span>
        </div>

        {{-- Motif rejet --}}
        @if ($demande->statut === 'rejetee' && $demande->note)
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <span class="font-semibold">Motif du rejet :</span> {{ $demande->note }}
            </div>
        @endif

        <div class="space-y-5">
            {{-- Infos personnelles --}}
            <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                <h2 class="mb-4 text-sm font-semibold text-[#388E24] uppercase tracking-wide">Informations personnelles</h2>
                <dl class="grid gap-3 sm:grid-cols-2">
                    @foreach ([
                        'Type'       => ucfirst($demande->type),
                        'Matricule'  => $demande->matricule,
                        'Civilité'   => $demande->civilite,
                        'Nom'        => $demande->nom,
                        'Prénoms'    => $demande->prenoms,
                        'WhatsApp'   => $demande->whatsapp ?? '-',
                    ] as $label => $val)
                        <div>
                            <dt class="text-xs font-semibold text-gray-500 uppercase">{{ $label }}</dt>
                            <dd class="mt-0.5 text-sm text-gray-900">{{ $val }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{-- Infos académiques --}}
            @if ($demande->type !== 'mobilite')
                <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-sm font-semibold text-[#388E24] uppercase tracking-wide">
                        Informations {{ ucfirst($demande->type) }}
                    </h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            'Date de naissance'  => $demande->date_naissance,
                            'Lieu de naissance'  => $demande->lieu_naissance,
                            'Pays de naissance'  => $demande->pays_naissance,
                            'Spécialité'         => $demande->specialite,
                            'Thème'              => $demande->theme,
                            'Cote'               => $demande->cote,
                            'Date soutenance'    => $demande->date_soutenance,
                            'Date PV'            => $demande->date_pv,
                        ] as $label => $val)
                            @if ($val)
                                <div>
                                    <dt class="text-xs font-semibold text-gray-500 uppercase">{{ $label }}</dt>
                                    <dd class="mt-0.5 text-sm text-gray-900">{{ $val }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            @else
                <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-sm font-semibold text-[#388E24] uppercase tracking-wide">Informations Mobilité</h2>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        @foreach ([
                            'Année académique'    => $demande->annee_academique,
                            'Année de thèse'      => $demande->annee_these,
                            'Première inscription'=> $demande->date_inscription,
                            'Directeur de thèse'  => $demande->directeur_nom,
                            'Titre directeur'     => $demande->directeur_titre,
                            'Programme'           => $demande->programme,
                            'Projet'              => $demande->projet,
                            "Université d'accueil"=> $demande->universite,
                            'Faculté'             => $demande->faculte,
                            'Département'         => $demande->departement,
                            'Centre'              => $demande->centre,
                            'Pays'                => $demande->pays,
                            'Début'               => $demande->date_debut,
                            'Fin'                 => $demande->date_fin,
                        ] as $label => $val)
                            @if ($val)
                                <div>
                                    <dt class="text-xs font-semibold text-gray-500 uppercase">{{ $label }}</dt>
                                    <dd class="mt-0.5 text-sm text-gray-900">{{ $val }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            @endif

            {{-- Pièces jointes --}}
            @if (!empty($demande->pieces))
                <div class="rounded-lg border border-[#dfe8dc] bg-white p-5 shadow-sm">
                    <h2 class="mb-4 text-sm font-semibold text-[#388E24] uppercase tracking-wide">Pièces jointes</h2>
                    <ul class="space-y-2">
                        @php
                            $labelspieces = [
                                'demande'           => 'Demande manuscrite',
                                'photo'             => "Photo d'identité",
                                'acte_naissance'    => 'Acte de naissance',
                                'attestation_bac'   => 'Attestation du Bac',
                                'quittance'         => 'Quittance (5 000 FCFA)',
                                'fiche_depot'       => 'Fiche de dépôt de mémoire',
                                'fiche_correction'  => 'Fiche de correction',
                            ];
                        @endphp
                        @foreach ($demande->pieces as $cle => $chemin)
                            <li class="flex items-center justify-between gap-4 rounded-lg border border-[#edf1eb] px-4 py-3">
                                <span class="text-sm text-gray-700">{{ $labelspieces[$cle] ?? $cle }}</span>
                                <a href="{{ route('demandes.piece', ['demande' => $demande->id, 'cle' => $cle]) }}"
                                   target="_blank"
                                   class="shrink-0 text-sm font-semibold text-[#388E24] hover:text-[#2E8B22]">
                                    Ouvrir
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Actions --}}
            @if ($demande->statut === 'en_attente')
                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button type="button" onclick="ouvrirRejet()"
                        class="rounded-lg border border-red-300 px-5 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors">
                        Rejeter la demande
                    </button>
                    <form method="POST" action="{{ route('demandes.valider', $demande) }}">
                        @csrf
                        <button type="submit"
                            class="w-full rounded-lg bg-[#388E24] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#2E8B22] transition-colors"
                            onclick="return confirm('Valider et pré-remplir le formulaire d\'attestation ?')">
                            Valider et générer l'attestation
                        </button>
                    </form>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal rejet --}}
    @if ($demande->statut === 'en_attente')
        <div id="modal-rejet"
             class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 p-4"
             onclick="if(event.target===this) fermerRejet()">
            <div class="w-full max-w-md rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-[#edf1eb] px-6 py-4">
                    <h2 class="text-base font-semibold text-gray-950">Rejeter la demande</h2>
                    <button onclick="fermerRejet()" class="text-xl font-bold leading-none text-gray-400 hover:text-gray-600">&times;</button>
                </div>
                <form method="POST" action="{{ route('demandes.rejeter', $demande) }}" class="px-6 py-5">
                    @csrf
                    <label class="block text-sm font-semibold text-gray-700">
                        Motif du rejet <span class="text-red-500">*</span>
                        <textarea name="motif_rejet" required rows="4"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-[#388E24] focus:outline-none focus:ring-2 focus:ring-[#388E24]/20"
                            placeholder="Expliquez le motif du rejet..."></textarea>
                    </label>
                    <div class="mt-4 flex justify-end gap-3">
                        <button type="button" onclick="fermerRejet()"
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
        <script>
            function ouvrirRejet() {
                document.getElementById('modal-rejet').classList.remove('hidden');
                document.getElementById('modal-rejet').classList.add('flex');
            }
            function fermerRejet() {
                document.getElementById('modal-rejet').classList.add('hidden');
                document.getElementById('modal-rejet').classList.remove('flex');
            }
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') fermerRejet();
            });
        </script>
    @endif
</x-app-layout>
