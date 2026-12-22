@include('errors.layout', [
    'code' => '404',
    'titre' => 'Page introuvable',
    'message' => 'La page demandée n’existe pas ou a été déplacée.',
    'detail' => 'Vérifiez l’adresse saisie ou utilisez les boutons ci-dessous pour reprendre la navigation.',
])
