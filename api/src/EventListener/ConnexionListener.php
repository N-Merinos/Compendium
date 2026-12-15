<?php

namespace App\EventListener;

use App\Entity\Utilisateur;
use App\Service\JournalActivite;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Inscrit chaque connexion réussie dans le journal d'activité. */
#[AsEventListener(event: 'lexik_jwt_authentication.on_authentication_success')]
class ConnexionListener
{
    public function __construct(private JournalActivite $journal)
    {
    }

    public function __invoke(AuthenticationSuccessEvent $evenement): void
    {
        $utilisateur = $evenement->getUser();
        if ($utilisateur instanceof Utilisateur) {
            $this->journal->enregistrer($utilisateur, 'connexion');
        }
    }
}
