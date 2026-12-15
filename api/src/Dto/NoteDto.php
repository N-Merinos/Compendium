<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Données attendues pour créer ou modifier une note. */
class NoteDto
{
    /**
     * @param string[] $sources adresses (URL) des sources citées, au moins une
     * @param string[] $tags    mots-clés personnels de l'utilisateur
     */
    public function __construct(
        #[Assert\NotBlank(message: 'Le titre est obligatoire.')]
        #[Assert\Length(max: 255)]
        public string $titre = '',

        #[Assert\NotBlank(message: 'Le contenu est obligatoire.')]
        public string $contenu = '',

        #[Assert\Count(min: 1, minMessage: 'Une note doit citer au moins une source.', max: 20)]
        #[Assert\All([
            new Assert\NotBlank(),
            new Assert\Length(max: 2048),
            new Assert\Url(message: "Une source doit être une adresse web valide.", protocols: ['http', 'https']),
        ])]
        public array $sources = [],

        #[Assert\Count(max: 30)]
        #[Assert\All([
            new Assert\NotBlank(),
            new Assert\Length(max: 100),
        ])]
        public array $tags = [],

        #[Assert\Choice(choices: ['nom', 'pseudo', 'anonyme'], message: 'Mode de signature inconnu.')]
        public ?string $modeSignature = null,

        /** Groupe dans lequel partager la note ; absent ou null = note personnelle. */
        #[Assert\Positive]
        public ?int $groupeId = null,
    ) {
    }
}
