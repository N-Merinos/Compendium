<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

class GroupeDto
{
    public function __construct(
        #[Assert\NotBlank(message: 'Le nom du groupe est obligatoire.')]
        #[Assert\Length(max: 100)]
        public string $nom = '',

        #[Assert\Length(max: 1000)]
        public ?string $sujet = null,
    ) {
    }
}
