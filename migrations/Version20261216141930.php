<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216141930 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE ecurie (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom VARCHAR(100) NOT NULL, marque_moteur VARCHAR(100) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_B51A9B7E6C6E55B5 ON ecurie (nom)');
        $this->addSql('CREATE TABLE infraction (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, nom_course VARCHAR(150) NOT NULL, description CLOB NOT NULL, date_infraction DATETIME NOT NULL, amende_euros INTEGER DEFAULT NULL, penalite_points INTEGER DEFAULT NULL, pilote_id INTEGER DEFAULT NULL, ecurie_id INTEGER DEFAULT NULL, CONSTRAINT FK_C1A458F5F510AAE9 FOREIGN KEY (pilote_id) REFERENCES pilote (id) NOT DEFERRABLE INITIALLY IMMEDIATE, CONSTRAINT FK_C1A458F557F92A74 FOREIGN KEY (ecurie_id) REFERENCES ecurie (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_C1A458F5F510AAE9 ON infraction (pilote_id)');
        $this->addSql('CREATE INDEX IDX_C1A458F557F92A74 ON infraction (ecurie_id)');
        $this->addSql('CREATE TABLE pilote (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, prenom VARCHAR(50) NOT NULL, nom VARCHAR(150) NOT NULL, points_licence INTEGER NOT NULL, statut VARCHAR(20) NOT NULL, date_debut_f1 DATE NOT NULL, ecurie_id INTEGER NOT NULL, CONSTRAINT FK_6A3254DD57F92A74 FOREIGN KEY (ecurie_id) REFERENCES ecurie (id) NOT DEFERRABLE INITIALLY IMMEDIATE)');
        $this->addSql('CREATE INDEX IDX_6A3254DD57F92A74 ON pilote (ecurie_id)');
        $this->addSql('CREATE TABLE user (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles CLOB NOT NULL, password VARCHAR(255) NOT NULL)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL ON user (email)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE ecurie');
        $this->addSql('DROP TABLE infraction');
        $this->addSql('DROP TABLE pilote');
        $this->addSql('DROP TABLE user');
    }
}
