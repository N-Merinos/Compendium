<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Exclusion d'un membre : le motif est obligatoire, les notes désignées servent de preuves. */
class ExclusionDto
{
    /**
     * @param int[] $notesIds notes signées du membre, dans ce groupe, citées à l'appui du motif
     */
    public function __construct(
        #[Assert\NotBlank(message: "Le motif de l'exclusion est obligatoire.")]
        #[Assert\Length(min: 10, max: 1000, minMessage: 'Le motif doit faire au moins 10 caractères.')]
        public string $motif = '',

        #[Assert\Count(max: 20, maxMessage: 'Vous pouvez désigner 20 notes au plus.')]
        #[Assert\All([new Assert\Type('int'), new Assert\Positive()])]
        public array $notesIds = [],
    ) {
    }
}
