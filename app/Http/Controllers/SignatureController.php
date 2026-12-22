<?php

namespace App\Http\Controllers;

use App\Models\{Attestation, Journal, Signature};
use App\Support\PdfTirage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;

class SignatureController extends Controller
{
    public function index(Request $request)
    {
        $liste = Signature::with('tirage.attestation')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get()
            ->filter(fn ($signature) => $this->active($signature) || $signature->statut !== 'en_attente');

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
        abort_unless($signature->user_id === $request->user()->id, 403, 'Cette attestation ne vous est pas attribuée.');

        $signature->loadMissing('tirage');
        if (! $signature->tirage) {
            abort(404, 'Le tirage associé à cette attestation est introuvable.');
        }

        if (! $signature->tirage->fichier) {
            abort(404, 'Le fichier PDF n’a pas encore été généré.');
        }

        $attestation = $signature->tirage->attestation;
        if ($attestation && $attestation->statut === 'signee') {
            PdfTirage::generer($signature->tirage);
        }

        $chemin = Storage::disk('local')->path($signature->tirage->fichier);
        if (! is_file($chemin)) {
            abort(404, 'Le fichier PDF est introuvable sur le serveur.');
        }

        return response()->file($chemin, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="attestation.pdf"',
        ]);
    }

    public function decider(Request $request, Signature $signature)
    {
        $d = $request->validate([
            'decision' => 'required|in:signer,rejeter',
            'password' => 'required|current_password',
            'motif' => 'required_if:decision,rejeter|nullable|string|max:500',
            'mode_validation' => 'required_if:decision,signer|in:numerique,upload,physique',
            'signature_data' => 'nullable|string',
            'signature_upload' => 'nullable|image|mimes:png,jpg,jpeg|max:1024',
        ], [
            'password.current_password' => 'Le mot de passe est incorrect.',
            'motif.required_if' => 'Vous devez indiquer le motif du rejet.',
            'mode_validation.required_if' => 'Choisissez une méthode de validation.',
        ]);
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
                $mode = $d['mode_validation'];
                $copie = null;

                if ($mode === 'numerique') {
                    if (! preg_match('/^data:image\\/(png|jpeg);base64,(.+)$/', $d['signature_data'] ?? '', $matches)) {
                        throw ValidationException::withMessages(['signature_data' => 'Veuillez dessiner votre signature dans la zone prévue.']);
                    }
                    $copie = "signatures/apposees/{$signature->id}.png";
                    $binaire = base64_decode($matches[2], true);
                    if ($binaire === false) {
                        throw ValidationException::withMessages(['signature_data' => 'La signature manuscrite est invalide.']);
                    }
                    Storage::disk('local')->put($copie, $binaire);
                }

                if ($mode === 'upload') {
                    if (! $request->hasFile('signature_upload')) {
                        throw ValidationException::withMessages(['signature_upload' => 'Sélectionnez une image de signature.']);
                    }
                    $temporaire = $request->file('signature_upload')->store('signatures/temporaire', 'local');
                    $extension = $request->file('signature_upload')->extension();
                    $copie = "signatures/apposees/{$signature->id}.{$extension}";
                    Storage::disk('local')->put($copie, Storage::disk('local')->get($temporaire));
                    Storage::disk('local')->delete($temporaire);
                }

                $statut = $mode === 'physique' ? 'approuvee' : 'signee';
                $signature->update([
                    'statut' => $statut,
                    'mode_validation' => $mode,
                    'signee_le' => now(),
                    'ip' => $request->ip(),
                    'image' => $copie,
                ]);

                $tirage = $signature->tirage;
                PdfTirage::generer($tirage);
                $signature->update(['empreinte_pdf' => hash('sha256', Storage::disk('local')->get($tirage->fichier))]);
                if (! $tirage->signatures()->whereNotIn('statut', ['signee', 'approuvee'])->exists()) {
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
