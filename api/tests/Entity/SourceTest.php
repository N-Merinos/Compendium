<?php

namespace App\Tests\Entity;

use App\Entity\Source;
use App\Enum\TypeSource;
use PHPUnit\Framework\TestCase;

class SourceTest extends TestCase
{
    public function testLibelleDUneSourceWebEstSonAdresse(): void
    {
        $source = (new Source())->setUrl('https://exemple.fr/page');

        $this->assertSame('https://exemple.fr/page', $source->getLibelle());
    }

    public function testLibelleDUnOuvrageComplet(): void
    {
        $source = (new Source())
            ->setType(TypeSource::Ouvrage)
            ->setTitrePage('Clean Code')
            ->setAuteur('Robert C. Martin')
            ->setAnnee(2008)
            ->setPassage('chapitre 3');

        $this->assertSame('Robert C. Martin, Clean Code (2008), chapitre 3', $source->getLibelle());
    }

    public function testLibelleDUnOuvrageMinimal(): void
    {
        $source = (new Source())->setType(TypeSource::Ouvrage)->setTitrePage('Le Petit Prince')->setAuteur('Saint-Exupéry');

        $this->assertSame('Saint-Exupéry, Le Petit Prince', $source->getLibelle());
    }

    public function testUneSourceEstWebParDefaut(): void
    {
        $this->assertSame(TypeSource::Web, (new Source())->getType());
    }
}
