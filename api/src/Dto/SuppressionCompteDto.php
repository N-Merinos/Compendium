<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Confirmation de la suppression de compte : le mot de passe est redemandé. */
class SuppressionCompteDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le mot de passe est obligatoire pour supprimer le compte.')]
        public string $motDePasse = '',
    ) {
    }
}
