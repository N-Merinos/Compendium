<?php

namespace App\Entity;

use App\Enum\ModeSignature;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'utilisateur')]
#[ORM\UniqueConstraint(name: 'uniq_utilisateur_email', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'uniq_utilisateur_pseudo', columns: ['pseudo'])]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_utilisateur')]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    /** Empreinte hachée du mot de passe, jamais le mot de passe en clair. */
    #[ORM\Column(name: 'mot_de_passe')]
    private string $motDePasse = '';

    #[ORM\Column(length: 50)]
    private string $pseudo = '';

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $nom = null;

    #[ORM\Column(name: 'est_majeur', type: Types::BOOLEAN)]
    private bool $estMajeur = false;

    #[ORM\Column(name: 'signature_defaut', length: 20, enumType: ModeSignature::class)]
    private ModeSignature $signatureDefaut = ModeSignature::Pseudo;

    #[ORM\Column(name: 'mode_daltonien', type: Types::BOOLEAN)]
    private bool $modeDaltonien = false;

    public function getId(): ?int { return $this->id; }

    public function getEmail(): string { return $this->email; }
    public function setEmail(string $email): static { $this->email = $email; return $this; }

    public function getPassword(): string { return $this->motDePasse; }
    public function setMotDePasse(string $motDePasseHache): static { $this->motDePasse = $motDePasseHache; return $this; }

    public function getPseudo(): string { return $this->pseudo; }
    public function setPseudo(string $pseudo): static { $this->pseudo = $pseudo; return $this; }

    public function getNom(): ?string { return $this->nom; }
    public function setNom(?string $nom): static { $this->nom = $nom; return $this; }

    public function isEstMajeur(): bool { return $this->estMajeur; }
    public function setEstMajeur(bool $estMajeur): static { $this->estMajeur = $estMajeur; return $this; }

    public function getSignatureDefaut(): ModeSignature { return $this->signatureDefaut; }
    public function setSignatureDefaut(ModeSignature $mode): static { $this->signatureDefaut = $mode; return $this; }

    public function isModeDaltonien(): bool { return $this->modeDaltonien; }
    public function setModeDaltonien(bool $actif): static { $this->modeDaltonien = $actif; return $this; }

    public function getUserIdentifier(): string { return $this->email; }

    public function getRoles(): array { return ['ROLE_USER']; }

    public function eraseCredentials(): void {}
}
