<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Données attendues pour créer un compte. */
class InscriptionDto
{
    public function __construct(
        #[Assert\NotBlank(message: "L'adresse e-mail est obligatoire.")]
        #[Assert\Email(message: "L'adresse e-mail n'est pas valide.")]
        #[Assert\Length(max: 180)]
        public string $email = '',

        #[Assert\NotBlank(message: 'Le pseudo est obligatoire.')]
        #[Assert\Length(min: 3, max: 50, minMessage: 'Le pseudo doit faire au moins 3 caractères.')]
        public string $pseudo = '',

        #[Assert\NotBlank(message: 'Le mot de passe est obligatoire.')]
        #[Assert\Length(min: 12, max: 72, minMessage: 'Le mot de passe doit faire au moins 12 caractères.')]
        public string $motDePasse = '',

        #[Assert\IsTrue(message: 'Vous devez déclarer avoir 18 ans ou plus.')]
        public bool $estMajeur = false,

        #[Assert\Length(max: 100)]
        public ?string $nom = null,
    ) {
    }
}
