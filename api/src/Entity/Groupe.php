<?php

namespace App\Entity;

use App\Enum\Visibilite;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'groupe')]
class Groupe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_groupe')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $sujet = null;

    #[ORM\Column(length: 20, enumType: Visibilite::class)]
    private Visibilite $visibilite = Visibilite::Prive;

    // Réservé aux phases suivantes (spéculatives) : non utilisé en phase 1.
    #[ORM\Column(name: 'tranche_age', length: 20, nullable: true)]
    private ?string $trancheAge = null;

    #[ORM\Column(name: 'contenu_18_autorise', type: Types::BOOLEAN)]
    private bool $contenu18Autorise = false;

    /** @var Collection<int, Appartenance> */
    #[ORM\OneToMany(mappedBy: 'groupe', targetEntity: Appartenance::class, orphanRemoval: true)]
    private Collection $appartenances;

    /** @var Collection<int, Note> */
    #[ORM\OneToMany(mappedBy: 'groupe', targetEntity: Note::class)]
    private Collection $notes;

    public function __construct()
    {
        $this->appartenances = new ArrayCollection();
        $this->notes = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getNom(): string { return $this->nom; }
    public function setNom(string $nom): static { $this->nom = $nom; return $this; }

    public function getSujet(): ?string { return $this->sujet; }
    public function setSujet(?string $sujet): static { $this->sujet = $sujet; return $this; }

    public function getVisibilite(): Visibilite { return $this->visibilite; }
    public function setVisibilite(Visibilite $visibilite): static { $this->visibilite = $visibilite; return $this; }

    public function getTrancheAge(): ?string { return $this->trancheAge; }
    public function setTrancheAge(?string $trancheAge): static { $this->trancheAge = $trancheAge; return $this; }

    public function isContenu18Autorise(): bool { return $this->contenu18Autorise; }
    public function setContenu18Autorise(bool $autorise): static { $this->contenu18Autorise = $autorise; return $this; }

    /** @return Collection<int, Appartenance> */
    public function getAppartenances(): Collection { return $this->appartenances; }

    /** @return Collection<int, Note> */
    public function getNotes(): Collection { return $this->notes; }
}
