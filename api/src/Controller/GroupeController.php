<?php

namespace App\Controller;

use App\Dto\ExclusionDto;
use App\Dto\GroupeDto;
use App\Dto\MembreDto;
use App\Dto\RoleDto;
use App\Entity\Appartenance;
use App\Entity\Groupe;
use App\Entity\Note;
use App\Entity\Utilisateur;
use App\Enum\ModeSignature;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use App\Security\GroupeVoter;
use App\Service\JournalActivite;
use App\Service\NotePresenter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/groupes')]
class GroupeController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private AppartenanceRepository $adhesions,
        private NotePresenter $presentateur,
        private JournalActivite $journal,
    ) {
    }

    /** Les groupes dont l'utilisateur est membre, avec son rôle dans chacun. */
    #[Route('', name: 'api_groupes_liste', methods: ['GET'])]
    public function liste(#[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $resultat = array_map(
            fn (Appartenance $a) => $this->resume($a->getGroupe(), $a->getRole()),
            $this->adhesions->dUnUtilisateur($utilisateur),
        );

        return $this->json($resultat);
    }

    /** Crée un groupe privé ; son créateur en devient le propriétaire. */
    #[Route('', name: 'api_groupes_creation', methods: ['POST'])]
    public function creer(#[MapRequestPayload] GroupeDto $dto, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $groupe = (new Groupe())->setNom(trim($dto->nom))->setSujet($dto->sujet);
        $this->em->persist($groupe);
        $this->em->persist(new Appartenance($utilisateur, $groupe, RoleGroupe::Proprietaire));
        $this->em->flush();

        $this->journal->enregistrer($utilisateur, 'creation_groupe', 'groupe', $groupe->getId(), $groupe->getId());

        return $this->json($this->resume($groupe, RoleGroupe::Proprietaire, 1), Response::HTTP_CREATED);
    }

    #[Route('/{id<\d+>}', name: 'api_groupes_detail', methods: ['GET'])]
    public function detail(Groupe $groupe, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $this->denyAccessUnlessGranted(GroupeVoter::VOIR, $groupe);

        $moi = $this->adhesions->trouver($utilisateur, $groupe);
        $donnees = $this->resume($groupe, $moi->getRole());
        $donnees['membres'] = array_map(fn (Appartenance $a) => [
            'id' => $a->getUtilisateur()->getId(),
            'pseudo' => $a->getUtilisateur()->getPseudo(),
            'role' => $a->getRole()->value,
            'dateAdhesion' => $a->getDateAdhesion()->format(\DATE_ATOM),
        ], $groupe->getAppartenances()->toArray());

        return $this->json($donnees);
    }

    /** Supprime le groupe : ses notes redeviennent personnelles pour leurs auteurs. */
    #[Route('/{id<\d+>}', name: 'api_groupes_suppression', methods: ['DELETE'])]
    public function supprimer(Groupe $groupe): JsonResponse
    {
        $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);

        $this->em->remove($groupe);
        $this->em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /** Toutes les notes partagées dans le groupe, visibles par ses membres. */
    #[Route('/{id<\d+>}/notes', name: 'api_groupes_notes', methods: ['GET'])]
    public function notes(Groupe $groupe, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $this->denyAccessUnlessGranted(GroupeVoter::VOIR, $groupe);

        $notes = $this->em->getRepository(Note::class)->findBy(['groupe' => $groupe], ['dateModification' => 'DESC']);

        return $this->json(array_map(fn (Note $n) => $this->presentateur->presenter($n, $utilisateur), $notes));
    }

    /** Ajoute un membre, désigné par son pseudo (propriétaire uniquement). */
    #[Route('/{id<\d+>}/membres', name: 'api_groupes_ajout_membre', methods: ['POST'])]
    public function ajouterMembre(Groupe $groupe, #[MapRequestPayload] MembreDto $dto, #[CurrentUser] Utilisateur $acteur): JsonResponse
    {
        $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);

        $invite = $this->em->getRepository(Utilisateur::class)->findOneBy(['pseudo' => trim($dto->pseudo)]);
        if ($invite === null) {
            return $this->json(['erreur' => 'Aucun utilisateur avec ce pseudo.'], Response::HTTP_NOT_FOUND);
        }
        if ($this->adhesions->trouver($invite, $groupe) !== null) {
            return $this->json(['erreur' => 'Cet utilisateur est déjà membre du groupe.'], Response::HTTP_CONFLICT);
        }

        $this->em->persist(new Appartenance($invite, $groupe, RoleGroupe::from($dto->role)));
        $this->em->flush();

        $this->journal->enregistrer(
            $acteur, 'adhesion_groupe', 'groupe', $groupe->getId(), $groupe->getId(),
            ['membre_id' => $invite->getId(), 'role' => $dto->role],
        );

        return $this->json(['pseudo' => $invite->getPseudo(), 'role' => $dto->role], Response::HTTP_CREATED);
    }

    /** Change le rôle d'un membre (propriétaire uniquement ; le rôle de propriétaire ne se transfère pas). */
    #[Route('/{id<\d+>}/membres/{idUtilisateur<\d+>}', name: 'api_groupes_role_membre', methods: ['PATCH'])]
    public function changerRole(
        Groupe $groupe,
        #[MapEntity(id: 'idUtilisateur')] Utilisateur $cible,
        #[MapRequestPayload] RoleDto $dto,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);

        $adhesion = $this->adhesions->trouver($cible, $groupe);
        if ($adhesion === null) {
            return $this->json(['erreur' => "Cet utilisateur n'est pas membre du groupe."], Response::HTTP_NOT_FOUND);
        }
        if ($adhesion->getRole() === RoleGroupe::Proprietaire) {
            return $this->json(['erreur' => 'Le rôle du propriétaire ne peut pas être modifié.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $adhesion->setRole(RoleGroupe::from($dto->role));
        $this->em->flush();

        return $this->json(['pseudo' => $cible->getPseudo(), 'role' => $dto->role]);
    }

    /**
     * Permet à un membre de quitter le groupe. Les notes qu'il y avait partagées redeviennent personnelles.
     * Pour retirer quelqu'un d'autre, le propriétaire doit passer par l'exclusion, qui exige un motif.
     */
    #[Route('/{id<\d+>}/membres/{idUtilisateur<\d+>}', name: 'api_groupes_retrait_membre', methods: ['DELETE'])]
    public function quitter(
        Groupe $groupe,
        #[MapEntity(id: 'idUtilisateur')] Utilisateur $cible,
        #[CurrentUser] Utilisateur $acteur,
    ): JsonResponse {
        if ($acteur->getId() !== $cible->getId()) {
            return $this->json(
                ['erreur' => "Pour retirer un membre, utilisez l'exclusion : un motif est obligatoire."],
                Response::HTTP_FORBIDDEN,
            );
        }

        $adhesion = $this->adhesions->trouver($cible, $groupe);
        if ($adhesion === null) {
            return $this->json(['erreur' => "Vous n'êtes pas membre de ce groupe."], Response::HTTP_NOT_FOUND);
        }
        if ($adhesion->getRole() === RoleGroupe::Proprietaire) {
            return $this->json(
                ['erreur' => 'Le propriétaire ne peut pas quitter son groupe : il doit le supprimer.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $this->detacherNotes($groupe, $cible);
        $this->em->remove($adhesion);
        $this->em->flush();
        $this->journal->enregistrer($acteur, 'depart_groupe', 'groupe', $groupe->getId(), $groupe->getId());

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Les notes signées d'un membre dans le groupe, proposées au propriétaire comme preuves d'une exclusion.
     * Les notes anonymes sont exclues : l'anonymat ne se lève pas dans cette version.
     */
    #[Route('/{id<\d+>}/membres/{idUtilisateur<\d+>}/notes', name: 'api_groupes_notes_membre', methods: ['GET'])]
    public function notesDuMembre(
        Groupe $groupe,
        #[MapEntity(id: 'idUtilisateur')] Utilisateur $cible,
        #[CurrentUser] Utilisateur $acteur,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);
        if ($this->adhesions->trouver($cible, $groupe) === null) {
            return $this->json(['erreur' => "Cet utilisateur n'est pas membre du groupe."], Response::HTTP_NOT_FOUND);
        }

        $notes = $this->em->getRepository(Note::class)->findBy(['groupe' => $groupe, 'auteur' => $cible], ['dateModification' => 'DESC']);
        $signees = array_values(array_filter($notes, fn (Note $n) => $n->getModeSignature() !== ModeSignature::Anonyme));

        return $this->json(array_map(fn (Note $n) => $this->presentateur->presenter($n, $acteur), $signees));
    }

    /**
     * Exclut un membre (propriétaire uniquement). Le motif est obligatoire ; les notes désignées sont copiées
     * dans le journal d'activité (MongoDB) avant d'être détachées du groupe, pour garder une trace des preuves.
     * La personne exclue retrouve ses notes dans son carnet personnel.
     */
    #[Route('/{id<\d+>}/membres/{idUtilisateur<\d+>}/exclusion', name: 'api_groupes_exclusion', methods: ['POST'])]
    public function exclure(
        Groupe $groupe,
        #[MapEntity(id: 'idUtilisateur')] Utilisateur $cible,
        #[MapRequestPayload] ExclusionDto $dto,
        #[CurrentUser] Utilisateur $acteur,
    ): JsonResponse {
        $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);

        $adhesion = $this->adhesions->trouver($cible, $groupe);
        if ($adhesion === null) {
            return $this->json(['erreur' => "Cet utilisateur n'est pas membre du groupe."], Response::HTTP_NOT_FOUND);
        }
        if ($adhesion->getRole() === RoleGroupe::Proprietaire) {
            return $this->json(['erreur' => 'Le propriétaire ne peut pas être exclu de son groupe.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        // Chaque preuve doit être une note signée de ce membre, dans ce groupe.
        $preuves = [];
        foreach (array_unique($dto->notesIds) as $idNote) {
            $note = $this->em->getRepository(Note::class)->find($idNote);
            if (
                $note === null
                || $note->getGroupe()?->getId() !== $groupe->getId()
                || $note->getAuteur()->getId() !== $cible->getId()
                || $note->getModeSignature() === ModeSignature::Anonyme
            ) {
                return $this->json(
                    ['erreur' => "Une des notes désignées n'est pas une note signée de ce membre dans ce groupe."],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
            $preuves[] = [
                'note_id' => $note->getId(),
                'titre' => $note->getTitre(),
                'contenu' => $note->getContenu(),
                'sources' => array_map(fn ($s) => $s->getLibelle(), $note->getSources()->toArray()),
                'date_creation' => $note->getDateCreation()->format(\DATE_ATOM),
            ];
        }

        $motif = trim($dto->motif);
        $nomGroupe = $groupe->getNom();
        $idGroupe = $groupe->getId();

        $this->detacherNotes($groupe, $cible);
        $this->em->remove($adhesion);
        $this->em->flush();

        // Une entrée pour le propriétaire (preuves comprises), une pour la personne exclue (elle voit le motif).
        $this->journal->enregistrer(
            $acteur, 'exclusion_membre', 'utilisateur', $cible->getId(), $idGroupe,
            ['motif' => $motif, 'preuves' => $preuves],
        );
        $this->journal->enregistrer(
            $cible, 'exclusion_subie', 'groupe', $idGroupe, $idGroupe,
            ['motif' => $motif, 'groupe' => $nomGroupe],
        );

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /** Les notes que cette personne avait partagées dans le groupe redeviennent personnelles. */
    private function detacherNotes(Groupe $groupe, Utilisateur $auteur): void
    {
        $this->em->createQuery('UPDATE App\Entity\Note n SET n.groupe = NULL WHERE n.groupe = :g AND n.auteur = :u')
            ->setParameter('g', $groupe)
            ->setParameter('u', $auteur)
            ->execute();
    }

    /** @return array<string, mixed> */
    private function resume(Groupe $groupe, RoleGroupe $role, ?int $nbMembres = null): array
    {
        return [
            'id' => $groupe->getId(),
            'nom' => $groupe->getNom(),
            'sujet' => $groupe->getSujet(),
            'role' => $role->value,
            'nbMembres' => $nbMembres ?? $groupe->getAppartenances()->count(),
        ];
    }
}
