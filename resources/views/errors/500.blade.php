@include('errors.layout', [
    'code' => '500',
    'titre' => 'Erreur interne',
    'message' => 'Une erreur inattendue empêche le serveur de terminer cette opération.',
    'detail' => 'Veuillez réessayer dans quelques instants. Si le problème persiste, contactez l’administrateur.',
])
