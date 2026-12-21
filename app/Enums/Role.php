<?php

namespace App\Enums;

enum Role: string
{
    case Administrateur = 'administrateur';
    case Directeur = 'directeur';
    case DirecteurAdjoint = 'directeur_adjoint';
    case Secretaire = 'secretaire';
    case Signataire = 'signataire';
}
