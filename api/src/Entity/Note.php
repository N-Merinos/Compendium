<?php

namespace App\Entity;

use App\Enum\ModeSignature;
use App\Repository\NoteRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NoteRepository::class)]
#[ORM\Table(name: 'note')]
#[ORM\HasLifecycleCallbacks]
class Note
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_note')]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $titre = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $contenu = '';

    #[ORM\Column(name: 'date_creation', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateCreation;

    #[ORM\Column(name: 'date_modification', type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $dateModification;

    #[ORM\Column(name: 'mode_signature', length: 20, enumType: ModeSignature::class)]
    private ModeSignature $modeSignature = ModeSignature::Pseudo;

    // Association ÉCRIRE : une note a exactement un auteur.
    #[ORM\ManyToOne(targetEntity: Utilisateur::class)]
    #[ORM\JoinColumn(name: 'id_auteur', referencedColumnName: 'id_utilisateur', nullable: false, onDelete: 'CASCADE')]
    private Utilisateur $auteur;

    // Association PARTAGER : vide si la note est personnelle, un seul groupe au maximum.
    #[ORM\ManyToOne(targetEntity: Groupe::class, inversedBy: 'notes')]
    #[ORM\JoinColumn(name: 'id_groupe', referencedColumnName: 'id_groupe', nullable: true, onDelete: 'SET NULL')]
    private ?Groupe $groupe = null;

    /** Association CITER (table citer). @var Collection<int, Source> */
    #[ORM\ManyToMany(targetEntity: Source::class)]
    #[ORM\JoinTable(name: 'citer')]
    #[ORM\JoinColumn(name: 'id_note', referencedColumnName: 'id_note', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'id_source', referencedColumnName: 'id_source', onDelete: 'CASCADE')]
    private Collection $sources;

    /** Association ÉTIQUETER (table etiqueter). @var Collection<int, Tag> */
    #[ORM\ManyToMany(targetEntity: Tag::class)]
    #[ORM\JoinTable(name: 'etiqueter')]
    #[ORM\JoinColumn(name: 'id_note', referencedColumnName: 'id_note', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'id_tag', referencedColumnName: 'id_tag', onDelete: 'CASCADE')]
    private Collection $tags;

    public function __construct(Utilisateur $auteur)
    {
        $this->auteur = $auteur;
        $this->dateCreation = new \DateTimeImmutable();
        $this->dateModification = $this->dateCreation;
        $this->sources = new ArrayCollection();
        $this->tags = new ArrayCollection();
    }

    #[ORM\PreUpdate]
    public function touchDateModification(): void
    {
        $this->dateModification = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getContenu(): string { return $this->contenu; }
    public function setContenu(string $contenu): static { $this->contenu = $contenu; return $this; }

    public function getDateCreation(): \DateTimeImmutable { return $this->dateCreation; }
    public function getDateModification(): \DateTimeImmutable { return $this->dateModification; }

    public function getModeSignature(): ModeSignature { return $this->modeSignature; }
    public function setModeSignature(ModeSignature $mode): static { $this->modeSignature = $mode; return $this; }

    public function getAuteur(): Utilisateur { return $this->auteur; }

    public function getGroupe(): ?Groupe { return $this->groupe; }
    public function setGroupe(?Groupe $groupe): static { $this->groupe = $groupe; return $this; }

    /** @return Collection<int, Source> */
    public function getSources(): Collection { return $this->sources; }
    public function addSource(Source $source): static
    {
        if (!$this->sources->contains($source)) { $this->sources->add($source); }
        return $this;
    }
    public function removeSource(Source $source): static { $this->sources->removeElement($source); return $this; }

    /** @return Collection<int, Tag> */
    public function getTags(): Collection { return $this->tags; }
    public function addTag(Tag $tag): static
    {
        if (!$this->tags->contains($tag)) { $this->tags->add($tag); }
        return $this;
    }
    public function removeTag(Tag $tag): static { $this->tags->removeElement($tag); return $this; }
}
