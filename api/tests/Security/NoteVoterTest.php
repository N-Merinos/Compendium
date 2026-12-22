<?php

namespace App\Tests\Security;

use App\Entity\Appartenance;
use App\Entity\Groupe;
use App\Entity\Note;
use App\Entity\Utilisateur;
use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use App\Security\NoteVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/** Qui peut voir, modifier ou supprimer une note (compétence C7 : droits d'accès côté serveur). */
class NoteVoterTest extends TestCase
{
    private Utilisateur $auteur;
    private Utilisateur $autre;
    private Groupe $groupe;
    /** @var array<string, Appartenance> adhésions connues, par adresse e-mail */
    private array $adhesions = [];

    protected function setUp(): void
    {
        $this->auteur = (new Utilisateur())->setEmail('auteur@exemple.fr');
        $this->autre = (new Utilisateur())->setEmail('autre@exemple.fr');
        $this->groupe = new Groupe();
        $this->adhesions = [];
    }

    private function voter(): NoteVoter
    {
        $depot = $this->createStub(AppartenanceRepository::class);
        $depot->method('trouver')->willReturnCallback(
            fn (Utilisateur $u, Groupe $g) => $g === $this->groupe ? ($this->adhesions[$u->getEmail()] ?? null) : null,
        );

        return new NoteVoter($depot);
    }

    private function membre(Utilisateur $u, RoleGroupe $role): void
    {
        $this->adhesions[$u->getEmail()] = new Appartenance($u, $this->groupe, $role);
    }

    private function vote(Utilisateur $utilisateur, string $droit, Note $note): int
    {
        $jeton = new UsernamePasswordToken($utilisateur, 'main', $utilisateur->getRoles());

        return $this->voter()->vote($jeton, $note, [$droit]);
    }

    private function notePrivee(): Note
    {
        return new Note($this->auteur);
    }

    private function noteDeGroupe(): Note
    {
        return (new Note($this->auteur))->setGroupe($this->groupe);
    }

    /** @return array<string, array{0: string}> */
    public static function droits(): array
    {
        return [['NOTE_VOIR'], ['NOTE_MODIFIER'], ['NOTE_SUPPRIMER']];
    }

    #[DataProvider('droits')]
    public function testLAuteurPeutToutFaire(string $droit): void
    {
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->auteur, $droit, $this->notePrivee()));
    }

    #[DataProvider('droits')]
    public function testUnAutreUtilisateurNePeutRienFaireSurUneNotePrivee(string $droit): void
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, $droit, $this->notePrivee()));
    }

    public function testUnMembreDuGroupePeutVoirMaisPasModifierNiSupprimer(): void
    {
        $this->membre($this->autre, RoleGroupe::Membre);
        $note = $this->noteDeGroupe();

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->autre, 'NOTE_VOIR', $note));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_MODIFIER', $note));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_SUPPRIMER', $note));
    }

    public function testUnLecteurPeutVoirMaisPasModifierNiSupprimer(): void
    {
        $this->membre($this->autre, RoleGroupe::Lecteur);
        $note = $this->noteDeGroupe();

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->autre, 'NOTE_VOIR', $note));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_MODIFIER', $note));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_SUPPRIMER', $note));
    }

    public function testLeProprietaireDuGroupePeutSupprimerMaisPasModifierLaNoteDUnAutre(): void
    {
        $this->membre($this->autre, RoleGroupe::Proprietaire);
        $note = $this->noteDeGroupe();

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($this->autre, 'NOTE_SUPPRIMER', $note));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_MODIFIER', $note));
    }

    public function testUnNonMembreNeVoitPasLaNoteDUnGroupe(): void
    {
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($this->autre, 'NOTE_VOIR', $this->noteDeGroupe()));
    }

    public function testLeVoterSAbstientPourUnAutreSujet(): void
    {
        $jeton = new UsernamePasswordToken($this->auteur, 'main', []);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter()->vote($jeton, new \stdClass(), ['NOTE_VOIR']));
    }
}
