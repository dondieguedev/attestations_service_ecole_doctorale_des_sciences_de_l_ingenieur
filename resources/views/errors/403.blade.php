@include('errors.layout', [
    'code' => '403',
    'titre' => 'Accès interdit',
    'message' => 'Vous n’avez pas les droits nécessaires pour consulter ou effectuer cette action.',
    'detail' => 'Votre rôle actuel ne permet pas d’accéder à cette ressource ou d’effectuer cette opération.'
])
