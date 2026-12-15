<?php

namespace App\Controller;

use App\Entity\Tag;
use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/tags')]
class TagController extends AbstractController
{
    /** Liste des mots-clés de l'utilisateur connecté, par ordre alphabétique. */
    #[Route('', name: 'api_tags_liste', methods: ['GET'])]
    public function liste(EntityManagerInterface $em, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $tags = $em->getRepository(Tag::class)->findBy(['proprietaire' => $utilisateur], ['libelle' => 'ASC']);

        return $this->json(array_map(fn (Tag $t) => $t->getLibelle(), $tags));
    }
}
