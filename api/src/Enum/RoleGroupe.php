<?php

namespace App\Enum;

enum RoleGroupe: string
{
    case Lecteur = 'lecteur';
    case Membre = 'membre';
    case Proprietaire = 'proprietaire';
}
