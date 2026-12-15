<?php

namespace App\Controller;

use App\Entity\Utilisateur;
use App\Service\JournalActivite;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/journal')]
class JournalController extends AbstractController
{
    /** Les 50 dernières actions de l'utilisateur connecté (jamais celles des autres). */
    #[Route('', name: 'api_journal', methods: ['GET'])]
    public function liste(JournalActivite $journal, #[CurrentUser] Utilisateur $utilisateur): JsonResponse
    {
        return $this->json($journal->recentes($utilisateur));
    }
}
