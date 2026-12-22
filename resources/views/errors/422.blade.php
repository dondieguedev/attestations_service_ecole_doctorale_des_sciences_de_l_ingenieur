@include('errors.layout', [
    'code' => '422',
    'titre' => 'Informations incorrectes',
    'message' => 'Les informations envoyées ne sont pas acceptées ou sont incomplètes.',
    'detail' => 'Revenez au formulaire et corrigez les champs indiqués avant de recommencer.',
])
