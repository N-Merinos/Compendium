<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/** Un tag est personnel : il appartient à un seul utilisateur (association POSSÉDER). */
#[ORM\Entity]
#[ORM\Table(name: 'tag')]
#[ORM\UniqueConstraint(name: 'uniq_tag_utilisateur_libelle', columns: ['id_utilisateur', 'libelle'])]
class Tag
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_tag')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $libelle = '';

    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(name: 'id_utilisateur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $proprietaire;

    public function __construct(Utilisateur $proprietaire, string $libelle)
    {
        $this->proprietaire = $proprietaire;
        $this->libelle = $libelle;
    }

    public function getId(): ?int { return $this->id; }

    public function getLibelle(): string { return $this->libelle; }
    public function setLibelle(string $libelle): static { $this->libelle = $libelle; return $this; }

    public function getProprietaire(): Utilisateur { return $this->proprietaire; }
}
