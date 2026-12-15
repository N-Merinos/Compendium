<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class RoleDto
{
    public function __construct(
        #[Assert\Choice(choices: ['lecteur', 'membre'], message: 'Rôle inconnu (lecteur ou membre).')]
        public string $role = 'membre',
    ) {
    }
}
