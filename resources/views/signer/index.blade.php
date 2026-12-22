<x-app-layout>
    <x-slot name="header">
        <div>
            <p class="text-sm font-semibold text-[#388E24]">Circuit de validation</p>
            <h1 class="mt-1 text-2xl font-semibold text-gray-950">Mes attestations</h1>
        </div>
    </x-slot>

    @php
        $champ = 'mt-2 w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm outline-none focus:border-[#388E24] focus:ring-2 focus:ring-[#388E24]/20';
    @endphp

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-8 sm:px-6">
        @if (session('ok'))
            <p class="rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">{{ session('ok') }}</p>
        @endif

        @if ($errors->any())
            <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <p class="font-semibold">Veuillez corriger les informations suivantes :</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="overflow-hidden rounded-lg border border-[#dfe8dc] bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#edf1eb] text-left">
                    <thead class="bg-[#f8faf7]">
                        <tr>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Attestation</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Bénéficiaire</th>
                            <th class="px-5 py-3 text-xs font-semibold uppercase text-gray-500">Votre décision</th>
                            <th class="px-5 py-3 text-right text-xs font-semibold uppercase text-gray-500">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#edf1eb]">
                        <?php if (count($liste) === 0): ?>
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-gray-500">Aucune attestation ne vous est attribuée.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($liste as $signature): ?>
                                <?php
                                    $attestation = $signature->tirage->attestation;
                                    $etat = match ($signature->statut) {
                                        'en_attente' => ['À valider', 'bg-amber-50 text-amber-700'],
                                        'signee' => ['Signée', 'bg-green-50 text-green-700'],
                                        'approuvee' => ['Approuvée – signature physique', 'bg-blue-50 text-blue-700'],
                                        'rejetee' => ['Rejetée', 'bg-red-50 text-red-700'],
                                        default => [str_replace('_', ' ', $signature->statut), 'bg-gray-100 text-gray-700'],
                                    };
                                ?>
                                <tr class="hover:bg-[#fbfcfa]">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-gray-950">{{ $attestation->numero }}</p>
                                        <p class="mt-1 text-xs capitalize text-gray-500">{{ $attestation->type }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-sm text-gray-700">{{ $attestation->donnees_figees['nom'] ?? '' }} {{ $attestation->donnees_figees['prenoms'] ?? '' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $etat[1] }}">{{ $etat[0] }}</span>
                                    </td>
                                    <td class="px-5 py-4 text-right">
                                        <?php if ($signature->statut === 'en_attente'): ?>
                                            <button type="button" data-open-validation="{{ $signature->id }}" class="mr-2 rounded-md border border-[#388E24] px-3 py-2 text-sm font-semibold text-[#388E24] hover:bg-[#f4f7f2]">Valider/Rejeter</button>
                                        <?php endif; ?>
                                        <a href="{{ route('signer.apercu', $signature) }}" target="_blank" class="text-sm font-semibold text-gray-700 hover:text-[#388E24]">Ouvrir</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Une fenêtre de validation par signature en attente --}}
    <?php foreach ($liste as $signature): ?>
        <?php if ($signature->statut === 'en_attente'): ?>
            <div id="validation-{{ $signature->id }}" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-950/50 px-4" role="dialog" aria-modal="true">
                <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-lg bg-white p-5 shadow-xl sm:p-6">
                    <div class="flex items-start justify-between">
                        <div>
                            <p class="text-sm font-semibold text-[#388E24]">{{ $signature->tirage->attestation->numero }}</p>
                            <h2 class="mt-1 text-xl font-semibold text-gray-950">Validation de l’attestation</h2>
                        </div>
                        <button type="button" data-close-validation="{{ $signature->id }}" class="rounded-md p-2 text-gray-500 hover:bg-gray-100" aria-label="Fermer">×</button>
                    </div>

                    <form method="POST" action="{{ route('signer.decider', $signature) }}" enctype="multipart/form-data" class="mt-5 space-y-5" x-data="signatureModal()">
                        @csrf

                        <label class="block text-sm font-semibold text-gray-700">Mot de passe
                            <input type="password" name="password" required autocomplete="current-password" class="{{ $champ }}">
                        </label>

                        <fieldset>
                            <legend class="text-sm font-semibold text-gray-700">Mode de validation</legend>
                            <div class="mt-2 grid gap-2 sm:grid-cols-3">
                                <label class="cursor-pointer rounded-md border border-gray-300 px-3 py-3 text-center text-sm font-semibold text-gray-700">
                                    <input type="radio" name="mode_validation" value="numerique" x-model="mode" class="mr-2" checked>Signature manuscrite
                                </label>
                                <label class="cursor-pointer rounded-md border border-gray-300 px-3 py-3 text-center text-sm font-semibold text-gray-700">
                                    <input type="radio" name="mode_validation" value="upload" x-model="mode" class="mr-2">Téléverser une image
                                </label>
                                <label class="cursor-pointer rounded-md border border-gray-300 px-3 py-3 text-center text-sm font-semibold text-gray-700">
                                    <input type="radio" name="mode_validation" value="physique" x-model="mode" class="mr-2">Signature physique
                                </label>
                            </div>
                        </fieldset>

                        <div x-show="mode === 'numerique'" class="space-y-2">
                            <p class="text-sm text-gray-600">Dessinez votre signature avec la souris ou l’écran tactile.</p>
                            <canvas x-ref="canvas" class="h-44 w-full touch-none rounded-md border border-gray-300 bg-white"></canvas>
                            <input type="hidden" name="signature_data" x-ref="signatureData">
                            <p x-show="erreur" x-text="erreur" class="text-sm text-red-700"></p>
                            <button type="button" @click="clearCanvas()" class="text-sm font-semibold text-gray-600 hover:text-[#388E24]">Effacer</button>
                        </div>

                        <div x-show="mode === 'upload'">
                            <label class="block text-sm font-semibold text-gray-700">Image de signature
                                <input type="file" name="signature_upload" accept="image/png,image/jpeg" class="mt-2 block w-full rounded-md border border-gray-300 bg-white text-sm file:mr-4 file:border-0 file:bg-[#edf6ea] file:px-4 file:py-2.5 file:font-semibold file:text-[#388E24]">
                            </label>
                        </div>

                        <div x-show="mode === 'physique'" class="rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-700">
                            Cette attestation sera approuvée, sans signature numérique sur le document. Elle devra être signée physiquement après impression.
                        </div>

                        <label class="block text-sm font-semibold text-gray-700">Motif en cas de rejet
                            <input name="motif" placeholder="Obligatoire uniquement pour le rejet" class="{{ $champ }}">
                        </label>

                        <div class="flex flex-wrap justify-end gap-3">
                            <button type="submit" name="decision" value="rejeter" class="rounded-md border border-red-300 px-4 py-2.5 text-sm font-semibold text-red-700 hover:bg-red-50">Rejeter</button>
                            <button type="submit" name="decision" value="signer" @click="prepareSignature($event)" class="rounded-md bg-[#388E24] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#2E8B24]">Valider</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <script>
        const basculerModal = (id, ouvrir) => {
            const modal = document.getElementById(`validation-${id}`);
            modal.classList.toggle('hidden', !ouvrir);
            modal.classList.toggle('flex', ouvrir);
        };

        document.querySelectorAll('[data-open-validation]').forEach((button) => {
            button.addEventListener('click', () => basculerModal(button.dataset.openValidation, true));
        });
        document.querySelectorAll('[data-close-validation]').forEach((button) => {
            button.addEventListener('click', () => basculerModal(button.dataset.closeValidation, false));
        });

        window.signatureModal = () => ({
            mode: 'numerique',
            aDessine: false,
            erreur: '',
            init() {
                const canvas = this.$refs.canvas;
                const context = canvas.getContext('2d');
                let drawing = false;

                // Le canvas mesure 0 px tant que la fenêtre est masquée :
                // on le dimensionne dès qu'il devient visible.
                new ResizeObserver(() => {
                    const width = canvas.clientWidth * 2;
                    const height = canvas.clientHeight * 2;
                    if (!width || !height || (canvas.width === width && canvas.height === height)) return;
                    canvas.width = width;
                    canvas.height = height;
                    context.scale(2, 2);
                    context.lineWidth = 2;
                    context.lineCap = 'round';
                    context.strokeStyle = '#111827';
                    this.aDessine = false;
                }).observe(canvas);

                const position = (event) => {
                    const rect = canvas.getBoundingClientRect();
                    return [event.clientX - rect.left - canvas.clientLeft, event.clientY - rect.top - canvas.clientTop];
                };

                canvas.addEventListener('pointerdown', (event) => {
                    drawing = true;
                    canvas.setPointerCapture(event.pointerId);
                    context.beginPath();
                    context.moveTo(...position(event));
                });
                canvas.addEventListener('pointermove', (event) => {
                    if (!drawing) return;
                    context.lineTo(...position(event));
                    context.stroke();
                    this.aDessine = true;
                    this.erreur = '';
                });
                ['pointerup', 'pointercancel'].forEach((type) => {
                    canvas.addEventListener(type, () => { drawing = false; });
                });
            },
            clearCanvas() {
                const canvas = this.$refs.canvas;
                canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
                this.$refs.signatureData.value = '';
                this.aDessine = false;
            },
            prepareSignature(event) {
                this.$refs.signatureData.value = '';
                if (this.mode !== 'numerique') return;
                if (!this.aDessine) {
                    event.preventDefault();
                    this.erreur = 'Veuillez dessiner votre signature.';
                    return;
                }
                this.$refs.signatureData.value = this.$refs.canvas.toDataURL('image/png');
            },
        });
    </script>
</x-app-layout>