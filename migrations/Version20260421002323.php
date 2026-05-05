<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260421002323 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE boissons ADD main_category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE boissons ADD CONSTRAINT FK_13E865EEC6C55574 FOREIGN KEY (main_category_id) REFERENCES categorie (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_13E865EEC6C55574 ON boissons (main_category_id)');
        $this->addSql('ALTER TABLE dessert ADD main_category_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE dessert ADD CONSTRAINT FK_79291B96C6C55574 FOREIGN KEY (main_category_id) REFERENCES categorie (id) NOT DEFERRABLE INITIALLY IMMEDIATE');
        $this->addSql('CREATE INDEX IDX_79291B96C6C55574 ON dessert (main_category_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE SCHEMA public');
        $this->addSql('ALTER TABLE boissons DROP CONSTRAINT FK_13E865EEC6C55574');
        $this->addSql('DROP INDEX IDX_13E865EEC6C55574');
        $this->addSql('ALTER TABLE boissons DROP main_category_id');
        $this->addSql('ALTER TABLE dessert DROP CONSTRAINT FK_79291B96C6C55574');
        $this->addSql('DROP INDEX IDX_79291B96C6C55574');
        $this->addSql('ALTER TABLE dessert DROP main_category_id');
    }
}
