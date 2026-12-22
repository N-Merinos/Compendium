<?php

namespace App\Tests\Security;

use App\Entity\Appartenance;
use App\Entity\Groupe;
use App\Entity\Utilisateur;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use App\Security\GroupeVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/** Qui peut voir un groupe et qui peut le gérer (membres, rôles, exclusion, suppression). */
class GroupeVoterTest extends TestCase
{
    private Groupe $groupe;

    protected function setUp(): void
    {
        $this->groupe = new Groupe();
    }

    private function vote(?RoleGroupe $role, string $droit): int
    {
        $utilisateur = (new Utilisateur())->setEmail('quelquun@exemple.fr');
        $adhesion = $role === null ? null : new Appartenance($utilisateur, $this->groupe, $role);

        $depot = $this->createStub(AppartenanceRepository::class);
        $depot->method('trouver')->willReturn($adhesion);

        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return (new GroupeVoter($depot))->vote($jeton, $this->groupe, [$droit]);
    }

    public function testToutMembreVoitLeGroupeQuelqueSoitSonRole(): void
    {
        foreach ([RoleGroupe::Lecteur, RoleGroupe::Membre, RoleGroupe::Proprietaire] as $role) {
            $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($role, 'GROUPE_VOIR'), $role->value);
        }
    }

    public function testUnNonMembreNeVoitPasLeGroupe(): void
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(null, 'GROUPE_VOIR'));
    }

    public function testSeulLeProprietairePeutGererLeGroupe(): void
    {
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote(RoleGroupe::Proprietaire, 'GROUPE_GERER'));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(RoleGroupe::Membre, 'GROUPE_GERER'));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(RoleGroupe::Lecteur, 'GROUPE_GERER'));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote(null, 'GROUPE_GERER'));
    }
}
