<?php

namespace App\Tests\Service;

use App\Entity\Note;
use App\Entity\Source;
use App\Entity\Tag;
use App\Entity\Utilisateur;
use App\Enum\ModeSignature;
use App\Enum\TypeSource;
use App\Service\NotePresenter;
use PHPUnit\Framework\TestCase;

/** Ce qu'une note révèle à ses lecteurs : signature, anonymat et tags personnels. */
class NotePresenterTest extends TestCase
{
    private NotePresenter $presentateur;
    private Utilisateur $auteur;
    private Utilisateur $lecteur;

    protected function setUp(): void
    {
        $this->presentateur = new NotePresenter();
        $this->auteur = (new Utilisateur())->setEmail('secret@exemple.fr')->setPseudo('auteur_secret')->setNom('Nom Secret');
        $this->lecteur = (new Utilisateur())->setEmail('lecteur@exemple.fr')->setPseudo('lecteur');
    }

    private function note(ModeSignature $mode): Note
    {
        $note = (new Note($this->auteur))->setTitre('Titre')->setContenu('Contenu')->setModeSignature($mode);
        $note->addSource((new Source())->setUrl('https://exemple.fr'));
        $note->addTag(new Tag($this->auteur, 'perso'));

        return $note;
    }

    public function testUneNoteAnonymeNeRevelePasSonAuteur(): void
    {
        $donnees = $this->presentateur->presenter($this->note(ModeSignature::Anonyme), $this->lecteur);
        $json = json_encode($donnees, JSON_THROW_ON_ERROR);

        $this->assertNull($donnees['signature']);
        $this->assertFalse($donnees['estMienne']);
        $this->assertStringNotContainsString('auteur_secret', $json);
        $this->assertStringNotContainsString('Nom Secret', $json);
        $this->assertStringNotContainsString('secret@exemple.fr', $json);
    }

    public function testLAuteurSAnonymeLuiMemeLuiEstReconnu(): void
    {
        $donnees = $this->presentateur->presenter($this->note(ModeSignature::Anonyme), $this->auteur);

        $this->assertTrue($donnees['estMienne']);
    }

    public function testSignatureParPseudoOuParNom(): void
    {
        $this->assertSame('auteur_secret', $this->presentateur->presenter($this->note(ModeSignature::Pseudo), $this->lecteur)['signature']);
        $this->assertSame('Nom Secret', $this->presentateur->presenter($this->note(ModeSignature::Nom), $this->lecteur)['signature']);
    }

    public function testLesTagsSontPersonnels(): void
    {
        $note = $this->note(ModeSignature::Pseudo);

        $this->assertSame([], $this->presentateur->presenter($note, $this->lecteur)['tags']);
        $this->assertSame(['perso'], $this->presentateur->presenter($note, $this->auteur)['tags']);
    }

    public function testLesSourcesIndiquentLeurTypeEtLeurLibelle(): void
    {
        $note = $this->note(ModeSignature::Pseudo);
        $note->addSource((new Source())->setType(TypeSource::Ouvrage)->setTitrePage('Refactoring')->setAuteur('Martin Fowler')->setAnnee(1999));

        $sources = $this->presentateur->presenter($note, $this->lecteur)['sources'];

        $this->assertCount(2, $sources);
        $this->assertSame('web', $sources[0]['type']);
        $this->assertSame('ouvrage', $sources[1]['type']);
        $this->assertSame('Martin Fowler, Refactoring (1999)', $sources[1]['libelle']);
        $this->assertNull($sources[1]['url']);
    }
}
