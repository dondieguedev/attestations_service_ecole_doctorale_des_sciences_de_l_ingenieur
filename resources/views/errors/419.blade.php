@include('errors.layout', [
    'code' => '419',
    'titre' => 'Session expirée',
    'message' => 'Votre formulaire n’est plus valide parce que la session a expiré ou a été remplacée.',
    'detail' => 'Reconnectez-vous puis recommencez l’opération depuis le début.',
])
