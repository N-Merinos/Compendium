<?php

namespace App\Service;

use App\Entity\Note;
use App\Entity\Source;
use App\Entity\Tag;
use App\Entity\Utilisateur;
use App\Enum\ModeSignature;

/** Transforme une note en tableau pour la réponse JSON, selon qui la lit. */
class NotePresenter
{
    /** @return array<string, mixed> */
    public function presenter(Note $note, Utilisateur $lecteur): array
    {
        $auteur = $note->getAuteur();
        $estMienne = $auteur === $lecteur;
        $signature = match ($note->getModeSignature()) {
            ModeSignature::Nom => $auteur->getNom() ?? $auteur->getPseudo(),
            ModeSignature::Pseudo => $auteur->getPseudo(),
            ModeSignature::Anonyme => null,
        };

        return [
            'id' => $note->getId(),
            'titre' => $note->getTitre(),
            'contenu' => $note->getContenu(),
            'dateCreation' => $note->getDateCreation()->format(\DATE_ATOM),
            'dateModification' => $note->getDateModification()->format(\DATE_ATOM),
            'modeSignature' => $note->getModeSignature()->value,
            // L'auteur d'une note anonyme n'est jamais révélé aux autres utilisateurs.
            'signature' => $signature,
            'estMienne' => $estMienne,
            'groupeId' => $note->getGroupe()?->getId(),
            'sources' => array_map(
                fn (Source $s) => [
                    'id' => $s->getId(),
                    'type' => $s->getType()->value,
                    'url' => $s->getUrl(),
                    'titre' => $s->getTitrePage(),
                    'auteur' => $s->getAuteur(),
                    'annee' => $s->getAnnee(),
                    'editeur' => $s->getEditeur(),
                    'passage' => $s->getPassage(),
                    'libelle' => $s->getLibelle(),
                ],
                $note->getSources()->toArray(),
            ),
            // Les tags sont personnels : seul leur propriétaire les voit.
            'tags' => $estMienne
                ? array_map(fn (Tag $t) => $t->getLibelle(), $note->getTags()->toArray())
                : [],
        ];
    }
}
