<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'source')]
class Source
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id_source')]
    private ?int $id = null;

    #[ORM\Column(length: 2048)]
    private string $url = '';

    #[ORM\Column(name: 'titre_page', length: 255, nullable: true)]
    private ?string $titrePage = null;

    public function getId(): ?int { return $this->id; }

    public function getUrl(): string { return $this->url; }
    public function setUrl(string $url): static { $this->url = $url; return $this; }

    public function getTitrePage(): ?string { return $this->titrePage; }
    public function setTitrePage(?string $titrePage): static { $this->titrePage = $titrePage; return $this; }
}
