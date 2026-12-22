@include('errors.layout', [
    'code' => '401',
    'titre' => 'Authentification requise',
    'message' => 'Vous devez être connecté pour accéder à cette page.',
    'detail' => 'Connectez-vous avec un compte autorisé, puis réessayez.',
])
