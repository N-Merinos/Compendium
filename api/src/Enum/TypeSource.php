<?php

namespace App\Enum;

/** Nature d'une source citée par une note. */
enum TypeSource: string
{
    /** Page web : l'adresse est obligatoire. */
    case Web = 'web';
    /** Ouvrage ou autre support physique (livre, revue, cours imprimé…) : titre et auteur obligatoires. */
    case Ouvrage = 'ouvrage';
}
