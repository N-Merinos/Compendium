<?php

namespace App\Enum;

enum ModeSignature: string
{
    case Nom = 'nom';
    case Pseudo = 'pseudo';
    case Anonyme = 'anonyme';
}
