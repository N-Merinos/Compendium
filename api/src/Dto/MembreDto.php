<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Ajout d'un membre à un groupe, par son pseudo. Le rôle de propriétaire ne s'attribue pas. */
class MembreDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le pseudo est obligatoire.')]
        public string $pseudo = '',

        #[Assert\Choice(choices: ['lecteur', 'membre'], message: 'Rôle inconnu (lecteur ou membre).')]
        public string $role = 'membre',
    ) {
    }
}
