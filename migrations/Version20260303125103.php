<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260303125103 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SEQUENCE boissons_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE bokit_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE SEQUENCE dessert_id_seq INCREMENT BY 1 MINVALUE 1 START 1');
        $this->addSql('CREATE TABLE boissons (id INT NOT NULL, name VARCHAR(255) NOT NULL, image VARCHAR(255) NOT NULL, rating DOUBLE PRECISION NOT NULL, description TEXT NOT NULL, delivery VARCHAR(100) NOT NULL, time VARCHAR(100) NOT NULL, price VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE bokit (id INT NOT NULL, name VARCHAR(255) NOT NULL, image VARCHAR(255) NOT NULL, rating DOUBLE PRECISION NOT NULL, description TEXT NOT NULL, delivery VARCHAR(100) NOT NULL, time VARCHAR(100) NOT NULL, price VARCHAR(20) NOT NULL, category VARCHAR(50) NOT NULL, PRIMARY KEY(id))');
        $this->addSql('CREATE TABLE dessert (id INT NOT NULL, name VARCHAR(255) NOT NULL, image VARCHAR(255) NOT NULL, rating DOUBLE PRECISION NOT NULL, description TEXT NOT NULL, delivery VARCHAR(100) NOT NULL, time VARCHAR(100) NOT NULL, price VARCHAR(20) NOT NULL, PRIMARY KEY(id))');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('DROP SEQUENCE boissons_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE bokit_id_seq CASCADE');
        $this->addSql('DROP SEQUENCE dessert_id_seq CASCADE');
        $this->addSql('DROP TABLE boissons');
        $this->addSql('DROP TABLE bokit');
        $this->addSql('DROP TABLE dessert');
    }
}
