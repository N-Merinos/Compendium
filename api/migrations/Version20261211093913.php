<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261211093913 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE appartenir (role VARCHAR(20) NOT NULL, date_adhesion DATETIME NOT NULL, id_utilisateur INT NOT NULL, id_groupe INT NOT NULL, INDEX IDX_A2A0D90C50EAE44 (id_utilisateur), INDEX IDX_A2A0D90C228E39CC (id_groupe), PRIMARY KEY (id_utilisateur, id_groupe)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE groupe (id_groupe INT AUTO_INCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, sujet LONGTEXT DEFAULT NULL, visibilite VARCHAR(20) NOT NULL, tranche_age VARCHAR(20) DEFAULT NULL, contenu_18_autorise TINYINT NOT NULL, PRIMARY KEY (id_groupe)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE note (id_note INT AUTO_INCREMENT NOT NULL, titre VARCHAR(255) NOT NULL, contenu LONGTEXT NOT NULL, date_creation DATETIME NOT NULL, date_modification DATETIME NOT NULL, mode_signature VARCHAR(20) NOT NULL, id_auteur INT NOT NULL, id_groupe INT DEFAULT NULL, INDEX IDX_CFBDFA14236D04AD (id_auteur), INDEX IDX_CFBDFA14228E39CC (id_groupe), PRIMARY KEY (id_note)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE citer (id_note INT NOT NULL, id_source INT NOT NULL, INDEX IDX_ABE70D77449DE616 (id_note), INDEX IDX_ABE70D7779BDCA9E (id_source), PRIMARY KEY (id_note, id_source)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE etiqueter (id_note INT NOT NULL, id_tag INT NOT NULL, INDEX IDX_CE04BF8D449DE616 (id_note), INDEX IDX_CE04BF8D9D2D5FD9 (id_tag), PRIMARY KEY (id_note, id_tag)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE source (id_source INT AUTO_INCREMENT NOT NULL, url VARCHAR(2048) NOT NULL, titre_page VARCHAR(255) DEFAULT NULL, PRIMARY KEY (id_source)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE tag (id_tag INT AUTO_INCREMENT NOT NULL, libelle VARCHAR(100) NOT NULL, id_utilisateur INT NOT NULL, UNIQUE INDEX uniq_tag_utilisateur_libelle (id_utilisateur, libelle), INDEX IDX_389B78350EAE44 (id_utilisateur), PRIMARY KEY (id_tag)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE utilisateur (id_utilisateur INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, mot_de_passe VARCHAR(255) NOT NULL, pseudo VARCHAR(50) NOT NULL, nom VARCHAR(100) DEFAULT NULL, est_majeur TINYINT NOT NULL, signature_defaut VARCHAR(20) NOT NULL, mode_daltonien TINYINT NOT NULL, UNIQUE INDEX uniq_utilisateur_email (email), UNIQUE INDEX uniq_utilisateur_pseudo (pseudo), PRIMARY KEY (id_utilisateur)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE appartenir ADD CONSTRAINT FK_A2A0D90C50EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE appartenir ADD CONSTRAINT FK_A2A0D90C228E39CC FOREIGN KEY (id_groupe) REFERENCES groupe (id_groupe) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14236D04AD FOREIGN KEY (id_auteur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14228E39CC FOREIGN KEY (id_groupe) REFERENCES groupe (id_groupe) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE citer ADD CONSTRAINT FK_ABE70D77449DE616 FOREIGN KEY (id_note) REFERENCES note (id_note) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE citer ADD CONSTRAINT FK_ABE70D7779BDCA9E FOREIGN KEY (id_source) REFERENCES source (id_source) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE etiqueter ADD CONSTRAINT FK_CE04BF8D449DE616 FOREIGN KEY (id_note) REFERENCES note (id_note) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE etiqueter ADD CONSTRAINT FK_CE04BF8D9D2D5FD9 FOREIGN KEY (id_tag) REFERENCES tag (id_tag) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE tag ADD CONSTRAINT FK_389B78350EAE44 FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE appartenir DROP FOREIGN KEY FK_A2A0D90C50EAE44');
        $this->addSql('ALTER TABLE appartenir DROP FOREIGN KEY FK_A2A0D90C228E39CC');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14236D04AD');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14228E39CC');
        $this->addSql('ALTER TABLE citer DROP FOREIGN KEY FK_ABE70D77449DE616');
        $this->addSql('ALTER TABLE citer DROP FOREIGN KEY FK_ABE70D7779BDCA9E');
        $this->addSql('ALTER TABLE etiqueter DROP FOREIGN KEY FK_CE04BF8D449DE616');
        $this->addSql('ALTER TABLE etiqueter DROP FOREIGN KEY FK_CE04BF8D9D2D5FD9');
        $this->addSql('ALTER TABLE tag DROP FOREIGN KEY FK_389B78350EAE44');
        $this->addSql('DROP TABLE appartenir');
        $this->addSql('DROP TABLE groupe');
        $this->addSql('DROP TABLE note');
        $this->addSql('DROP TABLE citer');
        $this->addSql('DROP TABLE etiqueter');
        $this->addSql('DROP TABLE source');
        $this->addSql('DROP TABLE tag');
        $this->addSql('DROP TABLE utilisateur');
    }
}
