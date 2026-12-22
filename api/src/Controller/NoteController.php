<?php

namespace App\Controller;

use App\Dto\NoteDto;
use App\Entity\Groupe;
use App\Entity\Note;
use App\Entity\Source;
use App\Entity\Tag;
use App\Entity\Utilisateur;
use App\Enum\ModeSignature;
use App\Enum\RoleGroupe;
use App\Enum\TypeSource;
use App\Repository\AppartenanceRepository;
use App\Repository\NoteRepository;
use App\Security\NoteVoter;
use App\Service\JournalActivite;
use App\Service\NotePresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/notes')]
class NoteController extends AbstractController
{
    public function __construct(
        private NotePresenter $presentateur,
        private AppartenanceRepository $adhesions,
        private JournalActivite $journal,
    ) {
    }

    /** Les notes écrites par l'utilisateur (personnelles ou partagées dans un groupe). */
    #[Route('', name: 'api_notes_liste', methods: ['GET'])]
    public function liste(Request $requete, NoteRepository $notes, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $resultat = $notes->rechercher(
            $utilisateur,
            $requete->query->get('tag'),
            $requete->query->get('q'),
            $requete->query->get('groupe'),
        );

        return $this->json(array_map(fn (Note $n) => $this->presentateur->presenter($n, $utilisateur), $resultat));
    }

    #[Route('', name: 'api_notes_creation', methods: ['POST'])]
    public function creer(
        #[MapRequestPayload] NoteDto $dto,
        EntityManagerInterface $em,
        #[CurrentUser] Utilisateur $utilisateur,
    ): JsonResponse {
        $note = new Note($utilisateur);
        if (($erreur = $this->appliquer($note, $dto, $utilisateur, $em)) !== null) {
            return $erreur;
        }

        $em->persist($note);
        $em->flush();

        $groupeId = $note->getGroupe()?->getId();
        $this->journal->enregistrer($utilisateur, 'creation_note', 'note', $note->getId(), $groupeId);
        if ($groupeId !== null) {
            $this->journal->enregistrer($utilisateur, 'partage_note', 'note', $note->getId(), $groupeId);
        }

        return $this->json($this->presentateur->presenter($note, $utilisateur), Response::HTTP_CREATED);
    }

    #[Route('/{id<\d+>}', name: 'api_notes_lecture', methods: ['GET'])]
    public function lire(Note $note, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $this->denyAccessUnlessGranted(NoteVoter::VOIR, $note);

        return $this->json($this->presentateur->presenter($note, $utilisateur));
    }

    #[Route('/{id<\d+>}', name: 'api_notes_modification', methods: ['PUT'])]
    public function modifier(
        Note $note,
        #[MapRequestPayload] NoteDto $dto,
        EntityManagerInterface $em,
        #[CurrentUser] Utilisateur $utilisateur,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(NoteVoter::MODIFIER, $note);

        $ancienGroupeId = $note->getGroupe()?->getId();
        if (($erreur = $this->appliquer($note, $dto, $utilisateur, $em)) !== null) {
            return $erreur;
        }
        $em->flush();

        $groupeId = $note->getGroupe()?->getId();
        $this->journal->enregistrer($utilisateur, 'modification_note', 'note', $note->getId(), $groupeId);
        if ($groupeId !== null && $groupeId !== $ancienGroupeId) {
            $this->journal->enregistrer($utilisateur, 'partage_note', 'note', $note->getId(), $groupeId);
        }

        return $this->json($this->presentateur->presenter($note, $utilisateur));
    }

    #[Route('/{id<\d+>}', name: 'api_notes_suppression', methods: ['DELETE'])]
    public function supprimer(Note $note, EntityManagerInterface $em, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $this->denyAccessUnlessGranted(NoteVoter::SUPPRIMER, $note);

        $idNote = $note->getId();
        $groupeId = $note->getGroupe()?->getId();
        // Si le propriétaire d'un groupe supprime la note d'un autre membre, on le consigne.
        $details = $note->getAuteur() !== $utilisateur ? ['auteur_id' => $note->getAuteur()->getId()] : [];

        $em->remove($note);
        $em->flush();

        $this->journal->enregistrer($utilisateur, 'suppression_note', 'note', $idNote, $groupeId, $details);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /** Copie les données validées dans la note ; renvoie une réponse d'erreur si une règle métier est violée. */
    private function appliquer(Note $note, NoteDto $dto, Utilisateur $utilisateur, EntityManagerInterface $em): ?JsonResponse
    {
        $mode = $dto->modeSignature !== null
            ? ModeSignature::from($dto->modeSignature)
            : $utilisateur->getSignatureDefaut();

        if ($mode === ModeSignature::Nom && ($utilisateur->getNom() === null || $utilisateur->getNom() === '')) {
            return $this->json(
                ['erreur' => "Vous n'avez pas renseigné de nom : choisissez le pseudo ou l'anonymat."],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        // Partage : seul un membre ou le propriétaire d'un groupe peut y ajouter du contenu (pas un lecteur).
        $groupe = null;
        if ($dto->groupeId !== null) {
            $groupe = $em->getRepository(Groupe::class)->find($dto->groupeId);
            $adhesion = $groupe !== null ? $this->adhesions->trouver($utilisateur, $groupe) : null;
            if ($adhesion === null || $adhesion->getRole() === RoleGroupe::Lecteur) {
                return $this->json(
                    ['erreur' => "Vous ne pouvez pas partager de note dans ce groupe."],
                    Response::HTTP_FORBIDDEN,
                );
            }
        }

        $note->setTitre(trim($dto->titre))
            ->setContenu($dto->contenu)
            ->setModeSignature($mode)
            ->setGroupe($groupe);

        // Sources : on réutilise une source identique déjà connue, sinon on la crée.
        $note->getSources()->clear();
        foreach ($dto->sourcesNormalisees() as $donnees) {
            $type = TypeSource::from($donnees['type']);
            $criteres = [
                'type' => $type,
                'url' => $donnees['url'],
                'titrePage' => $donnees['titre'],
                'auteur' => $donnees['auteur'],
                'annee' => $donnees['annee'],
                'editeur' => $donnees['editeur'],
                'passage' => $donnees['passage'],
            ];
            $source = $em->getRepository(Source::class)->findOneBy($criteres);
            if ($source === null) {
                $source = (new Source())
                    ->setType($type)
                    ->setUrl($donnees['url'])
                    ->setTitrePage($donnees['titre'])
                    ->setAuteur($donnees['auteur'])
                    ->setAnnee($donnees['annee'])
                    ->setEditeur($donnees['editeur'])
                    ->setPassage($donnees['passage']);
                $em->persist($source);
            }
            $note->addSource($source);
        }

        // Tags : personnels, donc recherchés parmi ceux de l'utilisateur.
        $note->getTags()->clear();
        foreach (array_unique(array_map(fn (string $t) => mb_strtolower(trim($t)), $dto->tags)) as $libelle) {
            $tag = $em->getRepository(Tag::class)->findOneBy(['proprietaire' => $utilisateur, 'libelle' => $libelle]);
            if ($tag === null) {
                $tag = new Tag($utilisateur, $libelle);
                $em->persist($tag);
            }
            $note->addTag($tag);
        }

        return null;
    }
}
