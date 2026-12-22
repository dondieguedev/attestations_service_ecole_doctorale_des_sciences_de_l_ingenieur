@include('errors.layout', [
    'code' => '503',
    'titre' => 'Service temporairement indisponible',
    'message' => 'La plateforme est temporairement en maintenance ou ne peut pas être jointe.',
    'detail' => 'Réessayez après quelques minutes.',
])
