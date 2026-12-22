@php($date = fn ($x) => \Carbon\Carbon::parse($x)->locale('fr')->translatedFormat('j F Y'))
<meta charset="utf-8">
<style>@page { margin: 1.8cm } body { font: 10.5pt "DejaVu Serif"; line-height: 1.28; text-align: justify } p { margin: 0 0 8pt } h3 { margin: 10pt 0 } table { page-break-inside: avoid }</style>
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
