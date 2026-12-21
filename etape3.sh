#!/usr/bin/env bash
# Étape 3 : saisie et PDF. À la racine du projet, avec fond.png à côté.
set -euo pipefail
[ -f routes/gestion.php ] && [ -f fond.png ] || { echo "Il faut l'étape 2 et fond.png à la racine."; exit 1; }
composer require barryvdh/laravel-dompdf
mkdir -p resources/attestations resources/views/{attestations,pdf}
cp fond.png resources/attestations/fond.png

cat > app/Http/Controllers/AttestationController.php <<'PHP'
<?php

namespace App\Http\Controllers;

use App\Models\{Acte, Attestation, Etudiant, Journal, Mobilite, Signataire, Signature, Soutenance, Specialite};
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttestationController extends Controller
{
    // champ => [libellé, type, obligatoire]
    public static function champs(string $type): array
    {
        $commun = ['civilite' => ['Civilité', 'civilite', 1], 'nom' => ['Nom', 'text', 1],
            'prenoms' => ['Prénoms', 'text', 1], 'matricule' => ['Matricule', 'text', 1]];

        if ($type === 'mobilite') {
            return $commun + [
                'annee_academique' => ['Année académique (2026-2027)', 'text', 1], 'annee_these' => ['Année de thèse', 'number', 1],
                'date_inscription' => ['Première inscription', 'date', 1], 'directeur_nom' => ['Directeur de thèse', 'text', 1],
                'directeur_titre' => ['Titre du directeur', 'text', 0], 'programme' => ['Programme de bourses', 'text', 1],
                'projet' => ['Projet de recherche', 'text', 1], 'universite' => ["Université d'accueil", 'text', 1],
                'faculte' => ['Faculté', 'text', 0], 'departement' => ['Département', 'text', 0], 'centre' => ['Centre', 'text', 0],
                'pays' => ['Pays', 'text', 1], 'date_debut' => ['Début', 'date', 1], 'date_fin' => ['Fin', 'date', 1],
            ];
        }

        return $commun + [
            'date_naissance' => ['Date de naissance', 'date', 1], 'lieu_naissance' => ['Lieu de naissance', 'text', 1],
            'pays_naissance' => ['Pays de naissance', 'text', 1], 'specialite' => ['Spécialité', 'text', 1],
            'theme' => ['Thème', 'text', 1], 'cote' => ['Cote', 'text', 1],
            'acte_numero' => ['N° de la note de service', 'text', 1], 'acte_date' => ['Date de la note', 'date', 1],
        ] + ($type === 'doctorat'
            ? ['date_soutenance' => ['Date de soutenance', 'date', 1]]
            : ['date_pv' => ['Date du PV de délibération', 'date', 1]]);
    }

    public function index()
    {
        return view('attestations.index', ['liste' => Attestation::with('tirages')->latest()->paginate(20)]);
    }

    public function create(Request $request)
    {
        $type = in_array($request->type, ['master', 'mobilite']) ? $request->type : 'doctorat';
        $v = [];
        $etudiant = $request->filled('matricule') ? Etudiant::where('matricule', $request->matricule)->first() : null;

        if ($etudiant) {
            $dossier = $type === 'mobilite'
                ? $etudiant->mobilites()->latest()->first()
                : $etudiant->soutenances()->where('niveau', $type)->latest()->first();
            $v = $etudiant->toArray() + ($dossier?->toArray() ?? []);
            if ($type !== 'mobilite' && $dossier) {
                $v['specialite'] = $dossier->specialite->libelle;
                $v['acte_numero'] = $dossier->acte?->numero;
                $v['acte_date'] = $dossier->acte?->date;
            }
            foreach (self::champs($type) as $nom => [, $genre]) {
                if ($genre === 'date' && ! empty($v[$nom])) {
                    $v[$nom] = \Carbon\Carbon::parse($v[$nom])->timezone(config('app.timezone'))->toDateString();
                }
            }
        }

        return view('attestations.create', ['type' => $type, 'champs' => self::champs($type), 'v' => $v,
            'trouve' => (bool) $etudiant]);
    }

    public function store(Request $request)
    {
        $type = $request->validate(['type' => 'required|in:doctorat,master,mobilite'])['type'];
        $regles = ['duplicata' => 'boolean', 'motif' => 'required_if:duplicata,1|nullable|string',
            'ancien_numero' => 'nullable|string|unique:attestations,numero', 'ancienne_date' => 'nullable|date',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'];
        foreach (self::champs($type) as $nom => [, $genre, $requis]) {
            $regles[$nom] = [$requis ? 'required' : 'nullable',
                match ($genre) { 'date' => 'date', 'number' => 'integer', default => 'string' }];
        }
        if ($type === 'mobilite') {
            $regles['date_fin'][] = 'after:date_debut';
        }
        $d = $request->validate($regles);

        $signataires = Signataire::where('type_attestation', $type)->get();
        if ($signataires->isEmpty()) {
            $this->refuser('Aucun signataire configuré pour ce type.');
        }

        $attestation = DB::transaction(function () use ($request, $type, $d, $signataires) {
            $identite = collect($d)->only('civilite', 'nom', 'prenoms', 'date_naissance', 'lieu_naissance', 'pays_naissance')->all();
            $etudiant = Etudiant::firstOrCreate(['matricule' => $d['matricule']], $identite);
            $dossier = $this->dossier($type, $etudiant, $d);
            $cle = $type === 'mobilite' ? 'mobilite_id' : 'soutenance_id';
            $att = Attestation::where($cle, $dossier?->id ?? 0)->first();
            $duplicata = $request->boolean('duplicata');

            if ($att && ! $duplicata) {
                $this->refuser("Attestation déjà délivrée (n° {$att->numero}). Cochez « Duplicata ».");
            }
            if ($att?->statut === 'annulee') {
                $this->refuser('Cette attestation est annulée.');
            }

            if (! $att) {
                $etudiant->update($identite);
                if ($request->hasFile('photo')) {
                    $etudiant->update(['photo' => $request->file('photo')->store('photos', 'local')]);
                }
                if ($type !== 'mobilite' && ! $etudiant->photo) {
                    $this->refuser('La photo est obligatoire.');
                }
                $dossier = $this->dossier($type, $etudiant, $d, true);
                $date = ($duplicata ? $d['ancienne_date'] ?? null : null) ?: now()->toDateString();
                $att = Attestation::create([
                    'type' => $type, $cle => $dossier->id, 'numero' => (string) Str::uuid(),
                    'date_delivrance' => $date, 'code_verification' => (string) Str::uuid(),
                    'donnees_figees' => collect($d)->only(array_keys(self::champs($type)))->all()
                        + ['photo' => $etudiant->photo],
                ]);
                $att->update(['numero' => ($duplicata ? $d['ancien_numero'] ?? null : null)
                    ?: sprintf('%04d-%s', $att->id, now()->year)]);
            }

            $tirage = $att->tirages()->create(['type' => $duplicata ? 'duplicata' : 'original',
                'motif' => $d['motif'] ?? null, 'user_id' => $request->user()->id]);
            foreach ($signataires as $s) {
                Signature::create(['tirage_id' => $tirage->id]
                    + $s->only('user_id', 'position', 'ordre', 'poste', 'nom_complet'));
            }

            $pdf = Pdf::loadView($type === 'mobilite' ? 'pdf.mobilite' : 'pdf.diplome', [
                'att' => $att, 'd' => $att->donnees_figees, 'duplicata' => $duplicata,
                'signatures' => $tirage->signatures->keyBy('position'),
            ])->setPaper('a4', $type === 'mobilite' ? 'portrait' : 'landscape');
            $fichier = "attestations/{$att->id}-{$tirage->id}.pdf";
            Storage::disk('local')->put($fichier, $pdf->output());
            $tirage->update(['fichier' => $fichier]);
            $att->update(['statut' => 'en_attente_signature']);
            Journal::create(['user_id' => $request->user()->id, 'action' => 'attestation.tirage',
                'details' => ['tirage' => $tirage->id]]);

            return $att;
        });

        return redirect()->route('attestations.index')->with('ok', "Attestation {$attestation->numero} générée.");
    }

    public function download(Attestation $attestation)
    {
        $tirage = $attestation->tirages()->latest('id')->firstOrFail();

        return Storage::disk('local')->download($tirage->fichier, "attestation-{$attestation->id}.pdf");
    }

    // Retrouve le dossier, ou le crée et le met à jour si $ecrire
    private function dossier(string $type, Etudiant $e, array $d, bool $ecrire = false)
    {
        if ($type === 'mobilite') {
            $cle = ['etudiant_id' => $e->id, 'annee_academique' => $d['annee_academique'], 'programme' => $d['programme']];

            return $ecrire
                ? Mobilite::updateOrCreate($cle, collect($d)->only((new Mobilite)->getConnection()->getSchemaBuilder()->getColumnListing('mobilites'))->all())
                : Mobilite::where($cle)->first();
        }
        $cle = ['etudiant_id' => $e->id, 'niveau' => $type,
            'specialite_id' => Specialite::firstOrCreate(['libelle' => $d['specialite']])->id];
        if (! $ecrire) {
            return Soutenance::where($cle)->first();
        }
        $acte = Acte::firstOrCreate(['numero' => $d['acte_numero']], ['date' => $d['acte_date']]);

        return Soutenance::updateOrCreate($cle, ['acte_id' => $acte->id]
            + collect($d)->only('theme', 'cote', 'date_soutenance', 'date_pv')->all());
    }

    private function refuser(string $message): never
    {
        throw ValidationException::withMessages(['attestation' => $message]);
    }
}
PHP

cat >> routes/gestion.php <<'PHP'

Route::middleware('auth')->controller(App\Http\Controllers\AttestationController::class)->group(function () {
    Route::middleware('can:generer-attestation')->group(function () {
        Route::get('attestations/nouvelle', 'create')->name('attestations.create');
        Route::post('attestations', 'store')->name('attestations.store');
    });
    Route::middleware('can:consulter-attestations')->group(function () {
        Route::get('attestations', 'index')->name('attestations.index');
        Route::get('attestations/{attestation}/pdf', 'download')->name('attestations.pdf');
    });
});
PHP

cat > resources/views/attestations/create.blade.php <<'BLADE'
<x-app-layout>
    @php($c = 'w-full rounded border-gray-300 dark:bg-gray-900 dark:text-gray-200')
    <div class="max-w-4xl mx-auto p-6 space-y-4 dark:text-gray-200">
        <form class="flex gap-3">
            <select name="type" class="rounded dark:bg-gray-900" onchange="this.form.submit()">
                @foreach (['doctorat', 'master', 'mobilite'] as $t) <option @selected($t === $type)>{{ $t }}</option> @endforeach
            </select>
            <input name="matricule" value="{{ request('matricule') }}" placeholder="Matricule" class="rounded dark:bg-gray-900">
            <x-primary-button>Rechercher</x-primary-button>
        </form>
        @if (request('matricule')) <p>{{ $trouve ? 'Étudiant trouvé : complétez ce qui manque.' : 'Nouvel étudiant.' }}</p> @endif
        @foreach ($errors->all() as $e) <p class="text-red-600">{{ $e }}</p> @endforeach

        <form method="POST" action="{{ route('attestations.store') }}" enctype="multipart/form-data" class="grid md:grid-cols-2 gap-3">
            @csrf <input type="hidden" name="type" value="{{ $type }}">
            @foreach ($champs as $nom => [$label, $genre, $requis])
                <label>{{ $label }}
                    @if ($genre === 'civilite')
                        <select name="{{ $nom }}" class="{{ $c }}">
                            @foreach (['Monsieur', 'Madame'] as $o) <option @selected(old($nom, $v[$nom] ?? '') === $o)>{{ $o }}</option> @endforeach
                        </select>
                    @else
                        <input type="{{ $genre }}" name="{{ $nom }}" value="{{ old($nom, $v[$nom] ?? '') }}" @required($requis) class="{{ $c }}">
                    @endif
                </label>
            @endforeach
            @if ($type !== 'mobilite') <label>Photo <input type="file" name="photo" accept="image/png,image/jpeg"></label> @endif
            <fieldset class="md:col-span-2 space-y-2">
                <label><input type="checkbox" name="duplicata" value="1" @checked(old('duplicata'))> Duplicata</label>
                <input name="motif" value="{{ old('motif') }}" placeholder="Motif du duplicata" class="{{ $c }}">
                <input name="ancien_numero" value="{{ old('ancien_numero') }}" placeholder="Ancien numéro (original hors application)" class="{{ $c }}">
                <label>Ancienne date <input type="date" name="ancienne_date" value="{{ old('ancienne_date') }}" class="{{ $c }}"></label>
            </fieldset>
            <x-primary-button>Générer</x-primary-button>
        </form>
    </div>
</x-app-layout>
BLADE

cat > resources/views/attestations/index.blade.php <<'BLADE'
<x-app-layout>
    <div class="max-w-4xl mx-auto p-6 space-y-2 dark:text-gray-200">
        @if (session('ok')) <p class="text-green-600">{{ session('ok') }}</p> @endif
        @can('generer-attestation') <a class="underline" href="{{ route('attestations.create') }}">Nouvelle attestation</a> @endcan
        @foreach ($liste as $a)
            <p>{{ $a->numero }} | {{ $a->type }} | {{ $a->donnees_figees['nom'] }} {{ $a->donnees_figees['prenoms'] }} | {{ $a->statut }}
                <a class="underline" href="{{ route('attestations.pdf', $a) }}">Télécharger (non signé)</a></p>
        @endforeach
        {{ $liste->links() }}
    </div>
</x-app-layout>
BLADE

cat > resources/views/pdf/diplome.blade.php <<'BLADE'
@php
    $img = fn ($p) => 'data:image/'.(str_ends_with($p, 'png') ? 'png' : 'jpeg').';base64,'.base64_encode(file_get_contents($p));
    $date = fn ($x) => \Carbon\Carbon::parse($x)->format('d/m/Y');
    $doc = $att->type === 'doctorat';
    $f = $d['civilite'] === 'Madame';
@endphp
<meta charset="utf-8">
<style>
    @page { margin: 0 } body { margin: 0; font: 11.5pt "DejaVu Serif"; line-height: 1.25 }
    div { position: absolute } .c { text-align: center } h1 { color: #00a14b; font: bold 19pt "DejaVu Sans"; margin: 4pt 0 }
    p { margin: 0 0 4pt }
</style>
<img src="{{ $img(resource_path('attestations/fond.png')) }}" style="position:absolute;left:0;top:0;width:842pt;height:594pt">
<div style="left:75pt;top:62pt"><img src="{{ $img(public_path('logo-uac.png')) }}" style="width:70pt"></div>
<div style="right:75pt;top:62pt"><img src="{{ $img(public_path('logo-edsi.png')) }}" style="width:70pt"></div>
<div class="c" style="left:160pt;width:522pt;top:58pt">
    <b>RÉPUBLIQUE DU BÉNIN<br><span style="font-size:9pt">MINISTÈRE DE L’ENSEIGNEMENT SUPÉRIEUR ET DE LA RECHERCHE SCIENTIFIQUE</span></b>
    <h1>Attestation Officielle de Succès<br>{{ $doc ? 'au Diplôme de Doctorat' : 'au Diplôme de Master de Recherche' }}</h1>
    N° {{ $att->numero }}/ED-SDI/DA/SA @if($duplicata) <b style="color:#c00">DUPLICATA</b> @endif
</div>
<div style="right:75pt;top:145pt"><img src="{{ $img(Storage::disk('local')->path($d['photo'])) }}" style="width:65pt;height:80pt"></div>
<div style="left:75pt;width:610pt;top:165pt">
    @if ($doc)
        <p>- Vu l’Arrêté N°2012-712/MESRS/CAB/DC/SGM/DGES/R-UP/SA du 31/12/2012 portant Organisation du Diplôme de Doctorat,</p>
        <p>- Vu l’Arrêté Rectoral N°015-2015/UAC/SG/VR-AARU/SCS/SP/CS/SA du 12/03/2015 portant Création, Organisation et Fonctionnement des Écoles Doctorales,</p>
        <p>- Vu la Note de Service N° {{ $d['acte_numero'] }} du {{ $date($d['acte_date']) }} portant désignation du jury et autorisation de soutenance,</p>
    @else
        <p>- Vu le décret N°2010-272 du 11 juin 2010 portant adoption du système LMD en République du Bénin,</p>
        <p>- Vu la note de service N° {{ $d['acte_numero'] }} du {{ $date($d['acte_date']) }} portant autorisation de soutenance,</p>
        <p>- Vu le rapport de soutenance et le procès-verbal de délibération du {{ $date($d['date_pv']) }},</p>
    @endif
</div>
<div style="left:75pt;width:692pt;top:260pt">
    <p>{{ $d['civilite'] }} <b>{{ $d['nom'] }} {{ $d['prenoms'] }}</b>,</p>
    <p>{{ $f ? 'Née' : 'Né' }} le {{ $date($d['date_naissance']) }} à {{ $d['lieu_naissance'] }} ({{ $d['pays_naissance'] }}), et {{ $f ? 'inscrite' : 'inscrit' }} sous le numéro matricule {{ $d['matricule'] }},</p>
    <p>a présenté avec succès {{ $doc ? 'le '.$date($d['date_soutenance']).' une Thèse de Doctorat' : 'un mémoire' }} sur le thème : « {{ $d['theme'] }} »</p>
    @if ($doc) <p>et a été {{ $f ? 'jugée' : 'jugé' }} digne du grade de DOCTEUR de l’Université d’Abomey-Calavi en Sciences de l’Ingénieur.</p> @endif
    <p>Spécialité : « {{ $d['specialite'] }} » &nbsp; Cote : « {{ $d['cote'] }} »</p>
    <p>En foi de quoi, la présente Attestation de Succès, valable pour un (01) an, lui est délivrée pour servir et valoir ce que de droit.</p>
    <p style="text-align:right">Abomey-Calavi, le {{ $att->date_delivrance->format('d/m/Y') }}</p>
</div>
@foreach (['gauche' => 75, 'milieu' => 321, 'droite' => 567] as $pos => $x)
    <div class="c" style="left:{{ $x }}pt;width:200pt;top:448pt;font-size:10pt">
        @if ($s = $signatures->get($pos)) {{ $s->poste }}<br><br><br><br><u><b>{{ $s->nom_complet }}</b></u>
        @elseif ($pos === 'milieu') L’Impétrant @endif
    </div>
@endforeach
<div class="c" style="left:75pt;width:692pt;top:525pt;font-size:8pt">Enregistré au Rectorat le .................... sous le N° ............/UAC/VR-AA/Sco-MD/SA</div>
BLADE

cat > resources/views/pdf/mobilite.blade.php <<'BLADE'
@php($date = fn ($x) => \Carbon\Carbon::parse($x)->locale('fr')->translatedFormat('j F Y'))
<meta charset="utf-8">
<style>@page { margin: 2cm } body { font: 11pt "DejaVu Serif"; line-height: 1.4; text-align: justify }</style>
<img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-uac.png'))) }}" style="width:70pt">
<img src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('logo-edsi.png'))) }}" style="width:70pt;float:right">
<p>Date : {{ $att->date_delivrance->format('d/m/Y') }}<br>N° de référence : {{ $att->numero }} @if($duplicata) <b>DUPLICATA</b> @endif</p>
<h3 style="text-align:center">ATTESTATION D’ACCORD POUR UNE MOBILITÉ DE RECHERCHE<br>DANS LE CADRE DU PROGRAMME DE BOURSES « {{ $d['programme'] }} »</h3>
<p>Nous attestons par la présente que {{ $d['civilite'] }} {{ $d['nom'] }} {{ $d['prenoms'] }} est {{ $d['civilite'] === 'Madame' ? 'inscrite' : 'inscrit' }} en thèse de doctorat au titre de l’année universitaire {{ $d['annee_academique'] }} à l’École Doctorale des Sciences de l’Ingénieur (ED-SDI), en année {{ $d['annee_these'] }}, sous la direction scientifique de {{ $d['directeur_nom'] }} {{ !empty($d['directeur_titre']) ? '('.$d['directeur_titre'].')' : '' }}. La date de première inscription en thèse est le {{ $date($d['date_inscription']) }}.</p>
<p>Nous avons pris connaissance de son intention de postuler au programme « {{ $d['programme'] }} » avec le projet de recherche suivant : {{ $d['projet'] }}.</p>
<p>Nous exprimons notre entier accord pour son éventuelle mobilité de recherche ({{ $d['pays'] }}), auprès de : {{ collect([$d['universite'], $d['faculte'] ?? null, $d['departement'] ?? null, $d['centre'] ?? null])->filter()->join(', ') }}, du {{ $date($d['date_debut']) }} au {{ $date($d['date_fin']) }}.</p>
<p>La présente attestation est délivrée pour servir et valoir ce que de droit.</p>
<table width="100%" style="margin-top:30pt;text-align:center"><tr>
    @foreach (['gauche', 'milieu', 'droite'] as $pos)
        @if ($s = $signatures->get($pos)) <td>{{ $s->poste }}<br><br><br><br>{{ $s->nom_complet }}</td> @endif
    @endforeach
    <td>Responsable scientifique<br><br><br><br>{{ $d['directeur_nom'] }}</td>
</tr></table>
BLADE

NAV=resources/views/layouts/navigation.blade.php
sed -i "/route('comptes.index')/i @can('consulter-attestations') <x-nav-link :href=\"route('attestations.index')\">Attestations</x-nav-link> @endcan" "$NAV"
echo "Terminé. Lancez : npm run build"
