@include('errors.layout', [
    'code' => isset($exception) ? $exception->getStatusCode() : 'Erreur',
    'titre' => 'Impossible de terminer la demande',
    'message' => 'Le serveur n’a pas pu traiter cette demande.',
    'detail' => 'Retournez à la page précédente ou utilisez le tableau de bord.',
])
