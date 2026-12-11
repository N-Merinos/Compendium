<?php

namespace App\Controller;

use App\Dto\InscriptionDto;
use App\Entity\Utilisateur;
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

    /** Renvoie le profil de l'utilisateur connecté (sert à tester le jeton). */
    #[Route('/moi', name: 'api_moi', methods: ['GET'])]
    public function moi(#[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        return $this->json([
            'id' => $utilisateur->getId(),
            'email' => $utilisateur->getEmail(),
            'pseudo' => $utilisateur->getPseudo(),
            'nom' => $utilisateur->getNom(),
            'modeDaltonien' => $utilisateur->isModeDaltonien(),
        ]);
    }
}
