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

    public function index(Request $request)
    {
        $query = Attestation::with([
            'tirages.user',
            'tirages.signatures.user',
        ]);

        if (! $request->user()->can('generer-attestation')) {
            $attestationIds = Signature::where('user_id', $request->user()->id)
                ->with('tirage')
                ->get()
                ->pluck('tirage.attestation_id')
                ->filter()
                ->unique();
            $query->whereIn('id', $attestationIds);
        }

        $liste = $query->latest()->paginate(20);

        // Collecter tous les IDs liés à ces attestations
        $tirageIds    = $liste->flatMap(fn ($a) => $a->tirages->pluck('id'))->all();
        $signatureIds = $liste->flatMap(fn ($a) => $a->tirages->flatMap(fn ($t) => $t->signatures->pluck('id')))->all();
        $attestationIds = $liste->pluck('id')->all();

        // Récupérer tous les journaux en filtrant en PHP pour éviter les problèmes json_extract MySQL
        $journaux = \App\Models\Journal::with('user')->oldest()->get()->filter(function ($j) use ($tirageIds, $signatureIds, $attestationIds) {
            return in_array($j->details['tirage'] ?? null, $tirageIds)
                || in_array($j->details['signature'] ?? null, $signatureIds)
                || in_array($j->details['attestation'] ?? null, $attestationIds);
        });

        // Indexer par attestation_id
        $historiqueParAttestation = [];
        foreach ($liste as $attestation) {
            $tirageIdsAtt = $attestation->tirages->pluck('id')->all();
            $sigIdsAtt    = $attestation->tirages->flatMap(fn ($t) => $t->signatures->pluck('id'))->all();
            $historiqueParAttestation[$attestation->id] = $journaux->filter(fn ($j) =>
                in_array($j->details['tirage'] ?? null, $tirageIdsAtt)
                || in_array($j->details['signature'] ?? null, $sigIdsAtt)
                || ($j->details['attestation'] ?? null) == $attestation->id
            )->values();
        }

        return view('attestations.index', [
            'liste' => $liste,
            'estGestionnaire' => $request->user()->can('generer-attestation'),
            'historiqueParAttestation' => $historiqueParAttestation,
        ]);
    }

    public function edit(Request $request, Attestation $attestation)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);

        return view('attestations.create', [
            'type' => $attestation->type,
            'champs' => self::champs($attestation->type),
            'v' => $attestation->donnees_figees,
            'trouve' => true,
            'attestation' => $attestation,
        ]);
    }

    public function create(Request $request)
    {
        $type = in_array($request->type, ['master', 'mobilite']) ? $request->type : 'doctorat';
        $v = [];
        $trouve = false;

        // Préremplissage depuis une demande validée
        if ($request->filled('demande')) {
            $demande = \App\Models\DemandeAttestation::find($request->demande);
            if ($demande && $demande->statut === 'validee') {
                $v = $demande->toArray();
                // Renommer whatsapp si présent, normaliser les clés
                $type = $demande->type;
                $trouve = true;
            }
        }

        // Préremplissage depuis le matricule (comportement existant)
        if (!$trouve) {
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
                $trouve = (bool) $etudiant;
            }
        }

        return view('attestations.create', ['type' => $type, 'champs' => self::champs($type), 'v' => $v,
            'trouve' => $trouve]);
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

            $rejetee = $att?->statut === 'rejetee';
            if ($rejetee) {
                $duplicata = $att->tirages()->latest('id')->value('type') === 'duplicata';
            }
            if ($att?->statut === 'en_attente_signature') {
                $this->refuser('Cette attestation attend encore des signatures.');
            }
            if ($att && ! $duplicata && ! $rejetee) {
                $this->refuser("Attestation déjà délivrée (n° {$att->numero}). Cochez « Duplicata ».");
            }
            if ($att?->statut === 'annulee') {
                $this->refuser('Cette attestation est annulée.');
            }

            if (! $att || $rejetee) {
                $etudiant->update($identite);
                if ($request->hasFile('photo')) {
                    $etudiant->update(['photo' => $request->file('photo')->store('photos', 'local')]);
                }
                if ($type !== 'mobilite' && ! $etudiant->photo) {
                    $this->refuser('La photo est obligatoire.');
                }
                $dossier = $this->dossier($type, $etudiant, $d, true);
                $date = ($duplicata ? $d['ancienne_date'] ?? null : null) ?: now()->toDateString();
                $att = Attestation::updateOrCreate(['id' => $att?->id], [
                    'type' => $type, $cle => $dossier->id, 'numero' => $att?->numero ?? (string) Str::uuid(),
                    'date_delivrance' => $date, 'code_verification' => $att?->code_verification ?? (string) Str::uuid(),
                    'donnees_figees' => collect($d)->only(array_keys(self::champs($type)))->all()
                        + ['photo' => $etudiant->photo],
                ]);
                $rejetee || $att->update(['numero' => ($duplicata ? $d['ancien_numero'] ?? null : null)
                    ?: sprintf('%04d-%s', $att->id, now()->year)]);
            }

            $tirage = $att->tirages()->create(['type' => $duplicata ? 'duplicata' : 'original',
                'motif' => $d['motif'] ?? null, 'user_id' => $request->user()->id]);
            foreach ($signataires as $s) {
                Signature::create(['tirage_id' => $tirage->id]
                    + $s->only('user_id', 'position', 'ordre', 'poste', 'nom_complet'));
            }

            \App\Support\PdfTirage::generer($tirage);
            $att->update(['statut' => 'en_attente_signature']);
            Journal::create(['user_id' => $request->user()->id, 'action' => 'attestation.tirage',
                'details' => ['tirage' => $tirage->id]]);

            return $att;
        });

        return redirect()->route('attestations.index')->with('ok', "Attestation {$attestation->numero} générée.");
    }

    public function update(Request $request, Attestation $attestation)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);

        $type = $attestation->type;
        $regles = ['photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'];
        foreach (self::champs($type) as $nom => [, $genre, $requis]) {
            $regles[$nom] = [$requis ? 'required' : 'nullable',
                match ($genre) { 'date' => 'date', 'number' => 'integer', default => 'string' }];
        }
        $d = $request->validate($regles);

        DB::transaction(function () use ($request, $attestation, $type, $d) {
            $identite = collect($d)->only('civilite', 'nom', 'prenoms', 'date_naissance', 'lieu_naissance', 'pays_naissance')->all();
            $etudiant = $type === 'mobilite'
                ? $attestation->mobilite->etudiant
                : $attestation->soutenance->etudiant;

            $etudiant->update($identite);

            if ($request->hasFile('photo')) {
                if ($etudiant->photo) {
                    Storage::disk('local')->delete($etudiant->photo);
                }
                $etudiant->update(['photo' => $request->file('photo')->store('photos', 'local')]);
            }

            $donnees = collect($d)->only(array_keys(self::champs($type)))->all()
                + ['photo' => $etudiant->photo];

            $attestation->update(['donnees_figees' => $donnees]);

            // Regénérer le PDF du dernier tirage
            $tirage = $attestation->tirages()->latest('id')->first();
            if ($tirage) {
                \App\Support\PdfTirage::generer($tirage);
            }

            Journal::create([
                'user_id' => $request->user()->id,
                'action' => 'attestation.modification',
                'details' => ['attestation' => $attestation->id],
            ]);
        });

        return redirect()->route('attestations.index')->with('ok', "Attestation {$attestation->numero} mise à jour.");
    }

    public function destroy(Request $request, Attestation $attestation)
    {
        abort_unless($request->user()->can('supprimer-attestation'), 403);

        DB::transaction(function () use ($attestation) {
            foreach ($attestation->tirages as $tirage) {
                if ($tirage->fichier) {
                    Storage::disk('local')->delete($tirage->fichier);
                }
                $tirage->signatures()->delete();
                $tirage->delete();
            }
            $attestation->delete();
        });

        Journal::create([
            'user_id' => $request->user()->id,
            'action' => 'attestation.suppression',
            'details' => ['numero' => $attestation->numero],
        ]);

        return redirect()->route('attestations.index')->with('ok', "Attestation {$attestation->numero} supprimée.");
    }

    public function download(Request $request, Attestation $attestation)
    {
        abort_unless($request->user()->can('generer-attestation'), 403, 'Le téléchargement est réservé aux administrateurs et secrétaires.');
        $tirage = $attestation->tirages()->latest('id')->first();
        if (! $tirage || ! $tirage->fichier) {
            abort(404, 'Le PDF de cette attestation n’a pas encore été généré.');
        }

        if ($attestation->statut === 'signee') {
            \App\Support\PdfTirage::generer($tirage);
        }

        $chemin = Storage::disk('local')->path($tirage->fichier);
        if (! is_file($chemin)) {
            abort(404, 'Le fichier PDF est introuvable sur le serveur.');
        }

        return response()->download(
            $chemin,
            "attestation-{$attestation->numero}.pdf",
        );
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
