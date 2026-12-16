<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/tags')]
class TagController extends AbstractController
{
    /** Les mots-clés de l'utilisateur connecté, par ordre alphabétique, avec le nombre de notes de chacun. */
    #[Route('', name: 'api_tags_liste', methods: ['GET'])]
    public function liste(EntityManagerInterface $em, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        $lignes = $em->createQuery(
            'SELECT t.libelle AS libelle, COUNT(n.id) AS nbNotes
             FROM App\Entity\Note n JOIN n.tags t
             WHERE t.proprietaire = :utilisateur
             GROUP BY t.id, t.libelle
             ORDER BY t.libelle ASC'
        )->setParameter('utilisateur', $utilisateur)->getResult();

        return $this->json(array_map(
            fn (array $l) => ['libelle' => $l['libelle'], 'nbNotes' => (int) $l['nbNotes']],
            $lignes,
        ));
    }
}
