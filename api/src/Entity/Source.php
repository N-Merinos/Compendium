<?php

namespace App\Entity;

use App\Enum\TypeSource;
use Doctrine\ORM\Mapping as ORM;

/**
 * Une source citée par une ou plusieurs notes : une page web ou un ouvrage physique.
 * Une source web a toujours une adresse ; une source de type ouvrage a toujours un titre et un auteur,
 * et peut en plus garder une adresse (par exemple la fiche du livre en ligne).
 */
#[ORM\Entity]
#[ORM\Table(name: 'source')]
class Source
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_source')]
    private ?int $id = null;

    #[ORM\Column(length: 10, enumType: TypeSource::class, options: ['default' => 'web'])]
    private TypeSource $type = TypeSource::Web;

    #[ORM\Column(length: 2048, nullable: true)]
    private ?string $url = null;

    /** Titre de la page ou de l'ouvrage. */
    #[ORM\Column(name: 'titre_page', length: 255, nullable: true)]
    private ?string $titrePage = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $auteur = null;

    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $annee = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $editeur = null;

    /** Page ou chapitre concerné (« p. 112 », « chapitre 3 »). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $passage = null;

    public function getId(): ?int { return $this->id; }

    public function getType(): TypeSource { return $this->type; }
    public function setType(TypeSource $type): static { $this->type = $type; return $this; }

    public function getUrl(): ?string { return $this->url; }
    public function setUrl(?string $url): static { $this->url = $url; return $this; }

    public function getTitrePage(): ?string { return $this->titrePage; }
    public function setTitrePage(?string $titrePage): static { $this->titrePage = $titrePage; return $this; }

    public function getAuteur(): ?string { return $this->auteur; }
    public function setAuteur(?string $auteur): static { $this->auteur = $auteur; return $this; }

    public function getAnnee(): ?int { return $this->annee; }
    public function setAnnee(?int $annee): static { $this->annee = $annee; return $this; }

    public function getEditeur(): ?string { return $this->editeur; }
    public function setEditeur(?string $editeur): static { $this->editeur = $editeur; return $this; }

    public function getPassage(): ?string { return $this->passage; }
    public function setPassage(?string $passage): static { $this->passage = $passage; return $this; }

    /** Texte court qui désigne la source : l'adresse pour le web, « Auteur, Titre (année) » pour un ouvrage. */
    public function getLibelle(): string
    {
        if ($this->type === TypeSource::Web) {
            return $this->url ?? '';
        }

        $texte = trim(($this->auteur ?? '') . ', ' . ($this->titrePage ?? ''), ', ');
        if ($this->annee !== null) {
            $texte .= ' (' . $this->annee . ')';
        }
        if ($this->passage !== null && $this->passage !== '') {
            $texte .= ', ' . $this->passage;
        }

        return $texte;
    }
}
