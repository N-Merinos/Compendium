<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Modification partielle du profil : seuls les champs envoyés sont changés. */
class PreferencesDto
{
    public function __construct(
        public ?bool $modeDaltonien = null,

        #[Assert\Choice(choices: ['nom', 'pseudo', 'anonyme'], message: 'Mode de signature inconnu.')]
        public ?string $signatureDefaut = null,

        #[Assert\Length(max: 100, maxMessage: 'Le nom ne doit pas dépasser 100 caractères.')]
        public ?string $nom = null,
    ) {
    }
}
