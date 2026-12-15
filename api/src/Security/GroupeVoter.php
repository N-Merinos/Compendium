<?php

namespace App\Security;

use App\Entity\Groupe;
use App\Entity\Utilisateur;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Règles d'accès aux groupes.
 * - Voir : tout membre, quel que soit son rôle.
 * - Gérer (membres, rôles, suppression du groupe) : le propriétaire seul.
 */
class GroupeVoter extends Voter
{
    public const VOIR = 'GROUPE_VOIR';
    public const GERER = 'GROUPE_GERER';

    public function __construct(private AppartenanceRepository $adhesions)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Groupe && in_array($attribute, [self::VOIR, self::GERER], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $utilisateur = $token->getUser();
        if (!$utilisateur instanceof Utilisateur) {
            return false;
        }

        $adhesion = $this->adhesions->trouver($utilisateur, $subject);

        return match ($attribute) {
            self::VOIR => $adhesion !== null,
            self::GERER => $adhesion?->getRole() === RoleGroupe::Proprietaire,
            default => false,
        };
    }
}
