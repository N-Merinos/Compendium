<?php

namespace App\Tests\Dto;

use App\Dto\ExclusionDto;
use App\Dto\InscriptionDto;
use App\Dto\PreferencesDto;
use App\Dto\SuppressionCompteDto;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Validation des données de compte : inscription, préférences, suppression et exclusion d'un membre. */
class ComptesDtoTest extends TestCase
{
    private ValidatorInterface $validateur;

    protected function setUp(): void
    {
        $this->validateur = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    private function nombreErreurs(object $dto): int
    {
        return count($this->validateur->validate($dto));
    }

    public function testInscriptionValide(): void
    {
        $dto = new InscriptionDto('alice@exemple.fr', 'alice', 'MotDePasse-2026', true);

        $this->assertSame(0, $this->nombreErreurs($dto));
    }

    public function testInscriptionRefuseUnMotDePasseTropCourt(): void
    {
        $this->assertSame(1, $this->nombreErreurs(new InscriptionDto('alice@exemple.fr', 'alice', 'court', true)));
    }

    public function testInscriptionExigeLaMajorite(): void
    {
        $this->assertSame(1, $this->nombreErreurs(new InscriptionDto('alice@exemple.fr', 'alice', 'MotDePasse-2026', false)));
    }

    public function testInscriptionRefuseUneAdresseInvalide(): void
    {
        $this->assertGreaterThan(0, $this->nombreErreurs(new InscriptionDto('pas-un-email', 'alice', 'MotDePasse-2026', true)));
    }

    public function testPreferencesValides(): void
    {
        $this->assertSame(0, $this->nombreErreurs(new PreferencesDto(true, 'anonyme', 'Alice Martin')));
        $this->assertSame(0, $this->nombreErreurs(new PreferencesDto()));
    }

    public function testPreferencesRefusentUneSignatureInconnue(): void
    {
        $this->assertSame(1, $this->nombreErreurs(new PreferencesDto(null, 'secret')));
    }

    public function testSuppressionDeCompteExigeLeMotDePasse(): void
    {
        $this->assertSame(1, $this->nombreErreurs(new SuppressionCompteDto('')));
        $this->assertSame(0, $this->nombreErreurs(new SuppressionCompteDto('MotDePasse-2026')));
    }

    public function testExclusionExigeUnMotifSuffisant(): void
    {
        $this->assertGreaterThan(0, $this->nombreErreurs(new ExclusionDto('', [])));
        $this->assertGreaterThan(0, $this->nombreErreurs(new ExclusionDto('court', [])));
        $this->assertSame(0, $this->nombreErreurs(new ExclusionDto('Notes répétitives hors sujet.', [12])));
    }

    public function testExclusionRefuseDesIdentifiantsDeNotesInvalides(): void
    {
        $this->assertGreaterThan(0, $this->nombreErreurs(new ExclusionDto('Notes répétitives hors sujet.', [-3])));
        $this->assertGreaterThan(0, $this->nombreErreurs(new ExclusionDto('Notes répétitives hors sujet.', ['abc'])));
    }
}
