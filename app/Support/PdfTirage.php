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
