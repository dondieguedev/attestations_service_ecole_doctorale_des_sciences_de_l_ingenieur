{{ $s->poste }}<br>
@if ($s->image)
    <img src="data:image/{{ str_ends_with($s->image, 'png') ? 'png' : 'jpeg' }};base64,{{ base64_encode(Storage::disk('local')->get($s->image)) }}" style="height:40pt;max-width:150pt">
@elseif ($s->mode_validation === 'physique')
    <div style="height:40pt;color:#388E24;font-size:9pt"><b>VALIDÉ – SIGNATURE PHYSIQUE</b></div>
@else
    <br><br><br>
@endif
<br><u><b>{{ $s->nom_complet }}</b></u>
