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
    N° {{ $att->numero }}/EDSDI/DA/SA @if($duplicata) <b style="color:#c00">DUPLICATA</b> @endif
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
        @if ($s = $signatures->get($pos)) @include('pdf.signature')

        @elseif ($pos === 'milieu') L’Impétrant @endif
    </div>
@endforeach
<div class="c" style="left:75pt;width:692pt;top:525pt;font-size:8pt">Enregistré au Rectorat le .................... sous le N° ............/UAC/VR-AA/Sco-MD/SA</div>
<img src="{{ $qr }}" style="position:absolute;left:76pt;top:512pt;width:38pt">
