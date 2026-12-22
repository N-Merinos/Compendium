<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/** Sources physiques : type, auteur, année, éditeur et passage ; l'adresse devient facultative pour un ouvrage. */
final class Version20261222090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajout des sources de type ouvrage (table source)';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE source ADD type VARCHAR(10) DEFAULT 'web' NOT NULL, ADD auteur VARCHAR(255) DEFAULT NULL, ADD annee SMALLINT DEFAULT NULL, ADD editeur VARCHAR(255) DEFAULT NULL, ADD passage VARCHAR(255) DEFAULT NULL, CHANGE url url VARCHAR(2048) DEFAULT NULL");
    }

    public function down(Schema $schema): void
    {
        // Les sources sans adresse (ouvrages) ne peuvent pas revenir à une colonne obligatoire : on les retire d'abord.
        $this->addSql("DELETE FROM source WHERE url IS NULL");
        $this->addSql("ALTER TABLE source DROP type, DROP auteur, DROP annee, DROP editeur, DROP passage, CHANGE url url VARCHAR(2048) NOT NULL");
    }
}
