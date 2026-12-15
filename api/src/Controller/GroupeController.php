<?php

namespace App\Controller;

use App\Dto\GroupeDto;
use App\Dto\MembreDto;
use App\Dto\RoleDto;
use App\Entity\Appartenance;
use App\Entity\Groupe;
use App\Entity\Note;
use App\Entity\Utilisateur;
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
     * Retire un membre (propriétaire) ou permet à un membre de quitter le groupe.
     * Les notes que cette personne avait partagées redeviennent personnelles.
     */
    #[Route('/{id<\d+>}/membres/{idUtilisateur<\d+>}', name: 'api_groupes_retrait_membre', methods: ['DELETE'])]
    public function retirerMembre(
        Groupe $groupe,
        #[MapEntity(id: 'idUtilisateur')] Utilisateur $cible,
        #[CurrentUser] Utilisateur $acteur,
    ): JsonResponse {
        if ($acteur !== $cible) {
            $this->denyAccessUnlessGranted(GroupeVoter::GERER, $groupe);
        }

        $adhesion = $this->adhesions->trouver($cible, $groupe);
        if ($adhesion === null) {
            return $this->json(['erreur' => "Cet utilisateur n'est pas membre du groupe."], Response::HTTP_NOT_FOUND);
        }
        if ($adhesion->getRole() === RoleGroupe::Proprietaire) {
            return $this->json(
                ['erreur' => 'Le propriétaire ne peut pas quitter son groupe : il doit le supprimer.'],
                Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $this->em->createQuery('UPDATE App\Entity\Note n SET n.groupe = NULL WHERE n.groupe = :g AND n.auteur = :u')
            ->setParameter('g', $groupe)
            ->setParameter('u', $cible)
            ->execute();
        $this->em->remove($adhesion);
        $this->em->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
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
