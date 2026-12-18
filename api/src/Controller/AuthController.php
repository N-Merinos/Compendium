<?php

namespace App\Controller;

use App\Dto\InscriptionDto;
use App\Dto\PreferencesDto;
use App\Dto\SuppressionCompteDto;
use App\Entity\Utilisateur;
use App\Enum\ModeSignature;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use App\Service\JournalActivite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api')]
class AuthController extends AbstractController
{
    #[Route('/inscription', name: 'api_inscription', methods: ['POST'])]
    public function inscription(
        #[MapRequestPayload] InscriptionDto $dto,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
    ): JsonResponse {
        $email = mb_strtolower(trim($dto->email));
        $pseudo = trim($dto->pseudo);
        $repo = $em->getRepository(Utilisateur::class);

        if ($repo->findOneBy(['email' => $email]) !== null) {
            return $this->json(['erreur' => 'Cette adresse e-mail est déjà utilisée.'], Response::HTTP_CONFLICT);
        }
        if ($repo->findOneBy(['pseudo' => $pseudo]) !== null) {
            return $this->json(['erreur' => 'Ce pseudo est déjà pris.'], Response::HTTP_CONFLICT);
        }

        $utilisateur = (new Utilisateur())
            ->setEmail($email)
            ->setPseudo($pseudo)
            ->setNom($dto->nom)
            ->setEstMajeur($dto->estMajeur);
        // Le mot de passe est haché avant d'être stocké : jamais en clair.
        $utilisateur->setMotDePasse($hasher->hashPassword($utilisateur, $dto->motDePasse));

        $em->persist($utilisateur);
        $em->flush();

        return $this->json(
            ['id' => $utilisateur->getId(), 'pseudo' => $utilisateur->getPseudo()],
            Response::HTTP_CREATED,
        );
    }

    /** Route de connexion : la requête est interceptée par le pare-feu (json_login), ce code n'est jamais exécuté. */
    #[Route('/login', name: 'api_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException('Cette route est gérée par le pare-feu de sécurité.');
    }

    /** Renvoie le profil de l'utilisateur connecté. */
    #[Route('/moi', name: 'api_moi', methods: ['GET'])]
    public function moi(#[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        return $this->json($this->profil($utilisateur));
    }

    /** Modifie les préférences du profil : mode daltonien, signature par défaut, nom. */
    #[Route('/moi', name: 'api_moi_preferences', methods: ['PATCH'])]
    public function preferences(
        #[MapRequestPayload] PreferencesDto $dto,
        EntityManagerInterface $em,
        #[CurrentUser] Utilisateur $utilisateur,
    ): JsonResponse {
        if ($dto->nom !== null) {
            $nom = trim($dto->nom);
            $utilisateur->setNom($nom === '' ? null : $nom);
        }
        if ($dto->signatureDefaut !== null) {
            $mode = ModeSignature::from($dto->signatureDefaut);
            if ($mode === ModeSignature::Nom && ($utilisateur->getNom() === null || $utilisateur->getNom() === '')) {
                return $this->json(
                    ['erreur' => "Renseignez votre nom avant de choisir la signature par nom."],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                );
            }
            $utilisateur->setSignatureDefaut($mode);
        }
        if ($dto->modeDaltonien !== null) {
            $utilisateur->setModeDaltonien($dto->modeDaltonien);
        }
        $em->flush();

        return $this->json($this->profil($utilisateur));
    }

    /**
     * Supprime le compte (droit à l'effacement). Le mot de passe est redemandé.
     * - Les notes, tags et adhésions de l'utilisateur disparaissent avec lui (suppression en cascade en base).
     * - Ses groupes sans autre membre sont supprimés ; s'il en possède où d'autres personnes sont présentes,
     *   la suppression est refusée tant qu'il ne les a pas supprimés.
     * - Son journal d'activité (MongoDB) est effacé, et son identité retirée des entrées des autres.
     */
    #[Route('/moi/suppression', name: 'api_moi_suppression', methods: ['POST'])]
    public function supprimerCompte(
        #[MapRequestPayload] SuppressionCompteDto $dto,
        EntityManagerInterface $em,
        UserPasswordHasherInterface $hasher,
        AppartenanceRepository $adhesions,
        JournalActivite $journal,
        #[CurrentUser] Utilisateur $utilisateur,
    ): JsonResponse {
        // 403 et non 401 : un 401 déconnecterait l'utilisateur côté interface.
        if (!$hasher->isPasswordValid($utilisateur, $dto->motDePasse)) {
            return $this->json(['erreur' => 'Mot de passe incorrect.'], Response::HTTP_FORBIDDEN);
        }

        $aSupprimer = [];
        $bloquants = [];
        foreach ($adhesions->dUnUtilisateur($utilisateur) as $adhesion) {
            if ($adhesion->getRole() !== RoleGroupe::Proprietaire) {
                continue;
            }
            $groupe = $adhesion->getGroupe();
            if ($groupe->getAppartenances()->count() > 1) {
                $bloquants[] = $groupe->getNom();
            } else {
                $aSupprimer[] = $groupe;
            }
        }
        if ($bloquants !== []) {
            return $this->json(
                ['erreur' => 'Vous êtes propriétaire de groupes qui ont d\'autres membres : supprimez-les d\'abord (' . implode(', ', $bloquants) . ').'],
                Response::HTTP_CONFLICT,
            );
        }

        $id = $utilisateur->getId();
        foreach ($aSupprimer as $groupe) {
            $em->remove($groupe);
        }
        $em->remove($utilisateur);
        $em->flush();
        $journal->effacer($id);

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /** @return array<string, mixed> */
    private function profil(Utilisateur $utilisateur): array
    {
        return [
            'id' => $utilisateur->getId(),
            'email' => $utilisateur->getEmail(),
            'pseudo' => $utilisateur->getPseudo(),
            'nom' => $utilisateur->getNom(),
            'modeDaltonien' => $utilisateur->isModeDaltonien(),
            'signatureDefaut' => $utilisateur->getSignatureDefaut()->value,
        ];
    }
}
