#!/usr/bin/env bash
# Étape 4 : signature, vérification, annulation. À lancer UNE fois.
set -euo pipefail
[ -f app/Http/Controllers/AttestationController.php ] || { echo "Lancez d'abord etape3.sh."; exit 1; }
composer require "chillerlan/php-qrcode:^5.0"
mkdir -p app/Support resources/views/signer

cat > database/migrations/2026_12_21_000003_add_image_to_signatures.php <<'PHP'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('signatures', fn (Blueprint $t) => $t->string('image')->nullable());
    }

    public function down(): void
    {
        Schema::table('signatures', fn (Blueprint $t) => $t->dropColumn('image'));
    }
};
PHP

cat > app/Support/PdfTirage.php <<'PHP'
<?php

namespace App\Support;

use App\Models\Tirage;
use Barryvdh\DomPDF\Facade\Pdf;
use chillerlan\QRCode\{QRCode, QROptions};
use chillerlan\QRCode\Output\QROutputInterface;
use Illuminate\Support\Facades\Storage;

class PdfTirage
{
    public static function generer(Tirage $tirage): void
    {
        $att = $tirage->attestation;
        $mobilite = $att->type === 'mobilite';
        $qr = (new QRCode(new QROptions(['outputType' => QROutputInterface::GDIMAGE_PNG])))
            ->render(route('verifier', $att->code_verification));

        $pdf = Pdf::loadView($mobilite ? 'pdf.mobilite' : 'pdf.diplome', [
            'att' => $att, 'd' => $att->donnees_figees, 'qr' => $qr,
            'duplicata' => $tirage->type === 'duplicata',
            'signatures' => $tirage->signatures()->get()->keyBy('position'),
        ])->setPaper('a4', $mobilite ? 'portrait' : 'landscape')->output();

        $fichier = "attestations/{$att->id}-{$tirage->id}.pdf";
        Storage::disk('local')->put($fichier, $pdf);
        $tirage->update(['fichier' => $fichier]);
    }
}
PHP

cat > resources/views/pdf/signature.blade.php <<'BLADE'
{{ $s->poste }}<br>
@if ($s->image)
    <img src="data:image/{{ str_ends_with($s->image, 'png') ? 'png' : 'jpeg' }};base64,{{ base64_encode(Storage::disk('local')->get($s->image)) }}" style="height:40pt;max-width:150pt">
@else
    <br><br><br>
@endif
<br><u><b>{{ $s->nom_complet }}</b></u>
BLADE

python3 - <<'PY'
import re, pathlib
def patch(f, old, new):
    p = pathlib.Path(f); s = p.read_text()
    assert old in s, f"Texte introuvable dans {f} : {old}"
    p.write_text(s.replace(old, new, 1))

v = 'resources/views/pdf/'
patch(v+'diplome.blade.php', "{{ $s->poste }}<br><br><br><br><u><b>{{ $s->nom_complet }}</b></u>", "@include('pdf.signature')\n")
patch(v+'mobilite.blade.php', "{{ $s->poste }}<br><br><br><br>{{ $s->nom_complet }}", "@include('pdf.signature')\n")
with open(v+'diplome.blade.php', 'a') as f:
    f.write('<img src="{{ $qr }}" style="position:absolute;left:76pt;top:512pt;width:38pt">\n')
with open(v+'mobilite.blade.php', 'a') as f:
    f.write('<p><img src="{{ $qr }}" style="width:60pt"></p>\n')

c = 'app/Http/Controllers/AttestationController.php'
patch(c, "if ($att && ! $duplicata) {", """$rejetee = $att?->statut === 'rejetee';
            if ($rejetee) {
                $duplicata = $att->tirages()->latest('id')->value('type') === 'duplicata';
            }
            if ($att?->statut === 'en_attente_signature') {
                $this->refuser('Cette attestation attend encore des signatures.');
            }
            if ($att && ! $duplicata && ! $rejetee) {""")
patch(c, "if (! $att) {", "if (! $att || $rejetee) {")
patch(c, "$att = Attestation::create([", "$att = Attestation::updateOrCreate(['id' => $att?->id], [")
patch(c, "'numero' => (string) Str::uuid(),", "'numero' => $att?->numero ?? (string) Str::uuid(),")
patch(c, "'code_verification' => (string) Str::uuid(),", "'code_verification' => $att?->code_verification ?? (string) Str::uuid(),")
patch(c, "$att->update(['numero' =>", "$rejetee || $att->update(['numero' =>")
p = pathlib.Path(c); s = p.read_text()
s, n = re.subn(r"\$pdf = Pdf::loadView.*?\$tirage->update\(\['fichier' => \$fichier\]\);",
               lambda m: "\\App\\Support\\PdfTirage::generer($tirage);", s, flags=re.S)
assert n == 1
# L'attestation doit avoir son statut avant le rendu, et le PDF n'est remis qu'une fois signé
p.write_text(s)
patch(c, "$tirage = $attestation->tirages()", "abort_unless($attestation->statut === 'signee', 403, 'Signatures incomplètes ou attestation annulée.');\n        $tirage = $attestation->tirages()")
PY

cat > app/Http/Controllers/SignatureController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\{Attestation, Journal, Signature};
use App\Support\PdfTirage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};

class SignatureController extends Controller
{
    public function index(Request $request)
    {
        $liste = Signature::with('tirage.attestation')
            ->where('user_id', $request->user()->id)->where('statut', 'en_attente')->get()
            ->filter(fn ($s) => $this->active($s) && $s->peutSigner($request->user()));

        return view('signer.index', ['liste' => $liste]);
    }

    public function image(Request $request)
    {
        $request->validate(['image' => 'required|image|mimes:png,jpg,jpeg|max:1024', 'password' => 'required|current_password']);
        $request->user()->update(['signature_image' => $request->file('image')->store('signatures', 'local')]);

        return back()->with('ok', 'Signature enregistrée.');
    }

    public function apercu(Request $request, Signature $signature)
    {
        abort_unless($signature->user_id === $request->user()->id && $this->active($signature), 403);

        return Storage::disk('local')->response($signature->tirage->fichier);
    }

    public function decider(Request $request, Signature $signature)
    {
        $d = $request->validate(['decision' => 'required|in:signer,rejeter', 'password' => 'required|current_password',
            'motif' => 'required_if:decision,rejeter|nullable|string|max:500']);
        $user = $request->user();

        DB::transaction(function () use ($request, $d, $user, $signature) {
            $att = Attestation::lockForUpdate()->find($signature->tirage->attestation_id);
            $signature->refresh();
            abort_unless($att->statut === 'en_attente_signature' && $this->active($signature)
                && $signature->peutSigner($user), 403);

            if ($d['decision'] === 'rejeter') {
                $signature->update(['statut' => 'rejetee', 'motif_rejet' => $d['motif'], 'ip' => $request->ip()]);
                $att->update(['statut' => 'rejetee']);
            } else {
                abort_unless((bool) $user->signature_image, 422, "Téléversez d'abord votre signature.");
                // Copie figée : changer de signature plus tard ne modifie pas ce document
                $copie = "signatures/apposees/{$signature->id}.".pathinfo($user->signature_image, PATHINFO_EXTENSION);
                Storage::disk('local')->put($copie, Storage::disk('local')->get($user->signature_image));
                $signature->update(['statut' => 'signee', 'signee_le' => now(), 'ip' => $request->ip(), 'image' => $copie]);

                $tirage = $signature->tirage;
                PdfTirage::generer($tirage);
                $signature->update(['empreinte_pdf' => hash('sha256', Storage::disk('local')->get($tirage->fichier))]);
                if (! $tirage->signatures()->where('statut', '!=', 'signee')->exists()) {
                    $att->update(['statut' => 'signee']);
                }
            }
            Journal::create(['user_id' => $user->id, 'action' => "signature.{$d['decision']}",
                'details' => ['signature' => $signature->id]]);
        });

        return redirect()->route('signer.index')->with('ok', 'Décision enregistrée.');
    }

    public function annuler(Request $request, Attestation $attestation)
    {
        $d = $request->validate(['motif' => 'required|string|max:500']);
        $attestation->update(['statut' => 'annulee']);
        Journal::create(['user_id' => $request->user()->id, 'action' => 'attestation.annulee',
            'details' => ['attestation' => $attestation->id] + $d]);

        return back()->with('ok', 'Attestation annulée.');
    }

    public function verifier(string $code)
    {
        return view('signer.verifier', ['a' => Attestation::where('code_verification', $code)->firstOrFail()]);
    }

    // Seul le dernier tirage d'une attestation en circuit peut être consulté ou signé
    private function active(Signature $s): bool
    {
        $att = $s->tirage->attestation;

        return $att->statut === 'en_attente_signature' && $att->tirages()->max('id') == $s->tirage_id;
    }
}
PHP

cat >> routes/gestion.php <<'PHP'

Route::controller(App\Http\Controllers\SignatureController::class)->group(function () {
    Route::get('verifier/{code}', 'verifier')->middleware('throttle:30,1')->name('verifier');
    Route::middleware('auth')->group(function () {
        Route::get('signer', 'index')->name('signer.index');
        Route::post('signer/image', 'image')->middleware('throttle:6,1')->name('signer.image');
        Route::get('signer/{signature}/pdf', 'apercu')->name('signer.apercu');
        Route::post('signer/{signature}', 'decider')->middleware('throttle:6,1')->name('signer.decider');
        Route::post('attestations/{attestation}/annuler', 'annuler')->middleware('can:annuler-attestation')->name('attestations.annuler');
    });
});
PHP

cat > resources/views/signer/index.blade.php <<'BLADE'
<x-app-layout>
    @php($c = 'rounded dark:bg-gray-900')
    <div class="max-w-4xl mx-auto p-6 space-y-4 dark:text-gray-200">
        @if (session('ok')) <p class="text-green-600">{{ session('ok') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach

        <form method="POST" action="{{ route('signer.image') }}" enctype="multipart/form-data" class="flex flex-wrap gap-3 items-center">
            @csrf
            <span>Ma signature ({{ auth()->user()->signature_image ? 'enregistrée' : 'absente' }})</span>
            <input type="file" name="image" accept="image/png,image/jpeg" required>
            <input type="password" name="password" placeholder="Mot de passe" required class="{{ $c }}">
            <x-primary-button>Téléverser</x-primary-button>
        </form>

        @forelse ($liste as $s)
            @php($a = $s->tirage->attestation)
            <div class="bg-white dark:bg-gray-800 rounded shadow p-4 space-y-2">
                <p>{{ $a->numero }} | {{ $a->type }} | {{ $a->donnees_figees['nom'] }} {{ $a->donnees_figees['prenoms'] }} | {{ $s->tirage->type }}
                    <a class="underline" target="_blank" href="{{ route('signer.apercu', $s) }}">Lire le document</a></p>
                <form method="POST" action="{{ route('signer.decider', $s) }}" class="flex flex-wrap gap-3">
                    @csrf
                    <input type="password" name="password" placeholder="Mot de passe" required class="{{ $c }}">
                    <input name="motif" placeholder="Motif si rejet" class="{{ $c }}">
                    <x-primary-button name="decision" value="signer">Signer</x-primary-button>
                    <x-danger-button name="decision" value="rejeter">Rejeter</x-danger-button>
                </form>
            </div>
        @empty
            <p>Aucune attestation à signer pour le moment.</p>
        @endforelse
    </div>
</x-app-layout>
BLADE

cat > resources/views/signer/verifier.blade.php <<'BLADE'
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<main style="font-family:sans-serif;max-width:500px;margin:40px auto;padding:0 16px">
    <h2>Vérification d’attestation, ED-SDI</h2>
    <p><b>{{ ['signee' => 'Attestation authentique et signée', 'annulee' => 'ATTESTATION ANNULÉE'][$a->statut] ?? 'Attestation non encore validée' }}</b></p>
    <p>N° {{ $a->numero }}<br>Type : {{ $a->type }}<br>Titulaire : {{ $a->donnees_figees['nom'] }} {{ $a->donnees_figees['prenoms'] }}<br>Délivrée le {{ $a->date_delivrance->format('d/m/Y') }}</p>
</main>
BLADE

cat > resources/views/attestations/index.blade.php <<'BLADE'
<x-app-layout>
    <div class="max-w-5xl mx-auto p-6 space-y-3 dark:text-gray-200">
        @if (session('ok')) <p class="text-green-600">{{ session('ok') }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach
        @can('generer-attestation') <a class="underline" href="{{ route('attestations.create') }}">Nouvelle attestation</a> @endcan
        @foreach ($liste as $a)
            <div class="bg-white dark:bg-gray-800 rounded shadow p-3">
                {{ $a->numero }} | {{ $a->type }} | {{ $a->donnees_figees['nom'] }} {{ $a->donnees_figees['prenoms'] }} | <b>{{ $a->statut }}</b>
                @if ($a->statut === 'signee') <a class="underline" href="{{ route('attestations.pdf', $a) }}">Télécharger</a> @endif
                @if ($a->statut === 'rejetee')
                    <p class="text-red-600">Motif : {{ \App\Models\Signature::whereIn('tirage_id', $a->tirages->pluck('id'))->where('statut', 'rejetee')->latest('id')->value('motif_rejet') }}</p>
                @endif
                @can('annuler-attestation')
                    @if ($a->statut !== 'annulee')
                        <form method="POST" action="{{ route('attestations.annuler', $a) }}" class="mt-2" onsubmit="return confirm('Annuler définitivement ?')">
                            @csrf <input name="motif" placeholder="Motif d’annulation" required class="rounded dark:bg-gray-900">
                            <x-danger-button>Annuler</x-danger-button>
                        </form>
                    @endif
                @endcan
            </div>
        @endforeach
        {{ $liste->links() }}
    </div>
</x-app-layout>
BLADE

NAV=resources/views/layouts/navigation.blade.php
sed -i "/route('comptes.index')/i <x-nav-link :href=\"route('signer.index')\">À signer</x-nav-link>" "$NAV"
echo "Terminé. Lancez : php artisan migrate && npm run build"
