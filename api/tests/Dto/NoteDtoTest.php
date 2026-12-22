<?php

namespace App\Tests\Dto;

use App\Dto\NoteDto;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Règles de validation d'une note et de ses sources (compétence C7 : règles métier côté serveur). */
class NoteDtoTest extends TestCase
{
    private ValidatorInterface $validateur;

    protected function setUp(): void
    {
        $this->validateur = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
    }

    /** @return string[] les messages d'erreur, indexés par le champ concerné */
    private function erreurs(NoteDto $dto): array
    {
        $messages = [];
        foreach ($this->validateur->validate($dto) as $violation) {
            $messages[] = $violation->getPropertyPath() . ' : ' . $violation->getMessage();
        }

        return $messages;
    }

    private function note(array $sources): NoteDto
    {
        return new NoteDto('Un titre', 'Un contenu', $sources);
    }

    public function testNoteAvecUneSourceWebEstValide(): void
    {
        $this->assertSame([], $this->erreurs($this->note(['https://exemple.fr/page'])));
    }

    public function testNoteAvecUnOuvrageCompletEstValide(): void
    {
        $ouvrage = ['type' => 'ouvrage', 'titre' => 'Clean Code', 'auteur' => 'Robert C. Martin', 'annee' => 2008];

        $this->assertSame([], $this->erreurs($this->note([$ouvrage])));
    }

    public function testUnOuvrageSansAdresseEstValide(): void
    {
        $this->assertSame([], $this->erreurs($this->note([['type' => 'ouvrage', 'titre' => 'Le Petit Prince', 'auteur' => 'Saint-Exupéry']])));
    }

    public function testUneNoteSansSourceEstRefusee(): void
    {
        $erreurs = $this->erreurs($this->note([]));

        $this->assertCount(1, $erreurs);
        $this->assertStringContainsString('au moins une source', $erreurs[0]);
    }

    public function testPlusDeVingtSourcesSontRefusees(): void
    {
        $sources = array_map(fn (int $i) => "https://exemple.fr/$i", range(1, 21));

        $this->assertStringContainsString('plus de 20 sources', $this->erreurs($this->note($sources))[0]);
    }

    /** @return array<string, array{0: mixed, 1: string}> */
    public static function sourcesInvalides(): array
    {
        return [
            'adresse sans protocole web' => [['ftp://exemple.fr'], "adresse web valide"],
            'texte qui n\'est pas une adresse' => [['pas une adresse'], "adresse web valide"],
            'source web sans adresse' => [[['type' => 'web']], "indiquez l'adresse web"],
            'ouvrage sans auteur' => [[['type' => 'ouvrage', 'titre' => 'Titre']], "nom de l'auteur"],
            'ouvrage sans titre' => [[['type' => 'ouvrage', 'auteur' => 'Auteur']], "titre de l'ouvrage"],
            'ouvrage avec titre vide' => [[['type' => 'ouvrage', 'titre' => '   ', 'auteur' => 'A']], "titre de l'ouvrage"],
            'année qui n\'est pas un nombre' => [[['type' => 'ouvrage', 'titre' => 'T', 'auteur' => 'A', 'annee' => 'abcd']], "l'année"],
            'année dans un futur lointain' => [[['type' => 'ouvrage', 'titre' => 'T', 'auteur' => 'A', 'annee' => 3000]], "l'année"],
            'ouvrage avec une adresse invalide' => [[['type' => 'ouvrage', 'titre' => 'T', 'auteur' => 'A', 'url' => 'oups']], "adresse web valide"],
            'type inconnu' => [[['type' => 'video', 'url' => 'https://exemple.fr']], "type doit être"],
            'format inattendu' => [[42], 'format invalide'],
        ];
    }

    #[DataProvider('sourcesInvalides')]
    public function testSourcesInvalidesSontRefusees(array $sources, string $messageAttendu): void
    {
        $erreurs = $this->erreurs($this->note($sources));

        $this->assertNotEmpty($erreurs, 'Une erreur était attendue.');
        $this->assertStringContainsString($messageAttendu, implode(' ', $erreurs));
    }

    public function testLeMessageIndiqueLeNumeroDeLaSource(): void
    {
        $erreurs = $this->erreurs($this->note(['https://exemple.fr/ok', ['type' => 'ouvrage', 'titre' => 'T']]));

        $this->assertStringContainsString('Source 2', $erreurs[0]);
    }

    public function testLAncienFormatEtLeNouveauDonnentLaMemeSourceSansDoublon(): void
    {
        $dto = $this->note(['https://a.fr', 'https://a.fr', ['type' => 'web', 'url' => 'https://a.fr']]);

        $this->assertCount(1, $dto->sourcesNormalisees());
        $this->assertSame('web', $dto->sourcesNormalisees()[0]['type']);
    }

    public function testUneSourceWebNeGardeQueSonAdresse(): void
    {
        $dto = $this->note([['type' => 'web', 'url' => 'https://a.fr', 'auteur' => 'Ignoré', 'titre' => 'Ignoré']]);

        $source = $dto->sourcesNormalisees()[0];
        $this->assertNull($source['auteur']);
        $this->assertNull($source['titre']);
    }

    public function testLesChampsVidesDevientNullEtLAnneeUnEntier(): void
    {
        $dto = $this->note([['type' => 'ouvrage', 'titre' => ' Titre ', 'auteur' => 'Auteur', 'annee' => '2008', 'editeur' => '  ']]);

        $source = $dto->sourcesNormalisees()[0];
        $this->assertSame('Titre', $source['titre']);
        $this->assertSame(2008, $source['annee']);
        $this->assertNull($source['editeur']);
    }

    public function testTitreEtContenuSontObligatoires(): void
    {
        $erreurs = $this->erreurs(new NoteDto('', '', ['https://exemple.fr']));

        $this->assertCount(2, $erreurs);
    }

    public function testModeDeSignatureInconnuEstRefuse(): void
    {
        $dto = new NoteDto('T', 'C', ['https://exemple.fr'], [], 'secret');

        $this->assertStringContainsString('signature', implode(' ', $this->erreurs($dto)));
    }

    public function testPlusDeTrenteTagsSontRefuses(): void
    {
        $tags = array_map(fn (int $i) => "tag$i", range(1, 31));

        $this->assertNotEmpty($this->erreurs(new NoteDto('T', 'C', ['https://exemple.fr'], $tags)));
    }
}
