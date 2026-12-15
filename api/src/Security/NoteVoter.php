<?php

namespace App\Security;

use App\Entity\Note;
use App\Entity\Utilisateur;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Règles d'accès aux notes, appliquées côté serveur.
 * - Voir : l'auteur, et tous les membres du groupe où la note est partagée.
 * - Modifier : l'auteur seul.
 * - Supprimer : l'auteur, ou le propriétaire du groupe où la note est partagée.
 */
class NoteVoter extends Voter
{
    public const VOIR = 'NOTE_VOIR';
    public const MODIFIER = 'NOTE_MODIFIER';
    public const SUPPRIMER = 'NOTE_SUPPRIMER';

    public function __construct(private AppartenanceRepository $adhesions)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Note
            && in_array($attribute, [self::VOIR, self::MODIFIER, self::SUPPRIMER], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        /** @var Note $subject */
        $estAuteur = $subject->getAuteur() === $utilisateur;
        $groupe = $subject->getGroupe();
        $adhesion = $groupe !== null ? $this->adhesions->trouver($utilisateur, $groupe) : null;

        return match ($attribute) {
            self::VOIR => $estAuteur || $adhesion !== null,
            self::MODIFIER => $estAuteur,
            self::SUPPRIMER => $estAuteur || $adhesion?->getRole() === RoleGroupe::Proprietaire,
            default => false,
        };
    }
}
