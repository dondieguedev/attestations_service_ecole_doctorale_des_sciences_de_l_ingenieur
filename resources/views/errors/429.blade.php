@include('errors.layout', [
    'code' => '429',
    'titre' => 'Trop de tentatives',
    'message' => 'Vous avez envoyé trop de demandes dans un court délai.',
    'detail' => 'Patientez quelques minutes avant de réessayer.',
])
