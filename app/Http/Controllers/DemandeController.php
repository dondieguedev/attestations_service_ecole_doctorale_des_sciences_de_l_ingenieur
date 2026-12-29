<?php

namespace App\Http\Controllers;

use App\Models\DemandeAttestation;
use App\Models\Journal;
use Illuminate\Http\Request;

class DemandeController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);

        $statut = $request->query('statut', 'en_attente');

        $liste = DemandeAttestation::when(
            in_array($statut, ['en_attente', 'validee', 'rejetee']),
            fn ($q) => $q->where('statut', $statut)
        )->latest()->paginate(20)->withQueryString();

        $compteurs = [
            'en_attente' => DemandeAttestation::where('statut', 'en_attente')->count(),
            'validee'    => DemandeAttestation::where('statut', 'validee')->count(),
            'rejetee'    => DemandeAttestation::where('statut', 'rejetee')->count(),
        ];

        return view('demandes.index', compact('liste', 'statut', 'compteurs'));
    }

    public function show(Request $request, DemandeAttestation $demande)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);

        return view('demandes.show', compact('demande'));
    }

    public function valider(Request $request, DemandeAttestation $demande)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);
        abort_unless($demande->statut === 'en_attente', 403, 'Cette demande a déjà été traitée.');

        $demande->update(['statut' => 'validee']);

        Journal::create([
            'user_id' => $request->user()->id,
            'action'  => 'demande.validee',
            'details' => ['demande' => $demande->id, 'matricule' => $demande->matricule],
        ]);

        return redirect()
            ->route('attestations.create', [
                'type'      => $demande->type,
                'matricule' => $demande->matricule,
                'demande'   => $demande->id,
            ])
            ->with('ok', "Demande validée - le formulaire est prérempli avec les informations de {$demande->nom} {$demande->prenoms}.");
    }

    public function rejeter(Request $request, DemandeAttestation $demande)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);
        abort_unless($demande->statut === 'en_attente', 403, 'Cette demande a déjà été traitée.');

        $request->validate([
            'motif_rejet' => 'required|string|max:500',
        ]);

        $demande->update([
            'statut'      => 'rejetee',
            'note'        => $request->motif_rejet,
        ]);

        Journal::create([
            'user_id' => $request->user()->id,
            'action'  => 'demande.rejetee',
            'details' => [
                'demande'  => $demande->id,
                'matricule'=> $demande->matricule,
                'motif'    => $request->motif_rejet,
            ],
        ]);

        return redirect()->route('demandes.index')
            ->with('ok', "Demande de {$demande->nom} {$demande->prenoms} rejetée.");
    }

    public function piece(Request $request, DemandeAttestation $demande, string $cle)
    {
        abort_unless($request->user()->can('generer-attestation'), 403);

        $pieces = $demande->pieces ?? [];
        abort_unless(isset($pieces[$cle]), 404);

        $chemin = \Illuminate\Support\Facades\Storage::disk('local')->path($pieces[$cle]);
        abort_unless(is_file($chemin), 404, 'Fichier introuvable.');

        return response()->file($chemin);
    }
}
