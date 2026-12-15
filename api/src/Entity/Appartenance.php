<?php

namespace App\Entity;

use App\Enum\RoleGroupe;
use App\Repository\AppartenanceRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Association APPARTENIR du MCD : un utilisateur dans un groupe, avec un rôle.
 * La clé primaire est composée de (id_utilisateur, id_groupe).
 */
#[ORM\Entity(repositoryClass: AppartenanceRepository::class)]
#[ORM\Table(name: 'appartenir')]
class Appartenance
{
    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $utilisateur;

    #[ORM\Id]
    #[ORM\ManyToOne(targetEntity: Groupe::class, inversedBy: 'appartenances')]
    #[ORM\JoinColumn(name: 'id_groupe', referencedColumnName: 'id_groupe', nullable: false, onDelete: 'CASCADE')]
    private Groupe $groupe;

    #[ORM\Column(length: 20, enumType: RoleGroupe::class)]
    private RoleGroupe $role = RoleGroupe::Membre;

    #[ORM\Column(name: 'date_adhesion', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateAdhesion;

    public function __construct(Utilisateur $utilisateur, Groupe $groupe, RoleGroupe $role = RoleGroupe::Membre)
    {
        $this->utilisateur = $utilisateur;
        $this->groupe = $groupe;
        $this->role = $role;
        $this->dateAdhesion = new \DateTimeImmutable();
    }

    public function getUtilisateur(): Utilisateur { return $this->utilisateur; }
    public function getGroupe(): Groupe { return $this->groupe; }

    public function getRole(): RoleGroupe { return $this->role; }
    public function setRole(RoleGroupe $role): static { $this->role = $role; return $this; }

    public function getDateAdhesion(): \DateTimeImmutable { return $this->dateAdhesion; }
}
