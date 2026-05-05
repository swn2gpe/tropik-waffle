<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260503000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add type/available to ingredient, add main_category_id to menu';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE ingredient ADD COLUMN IF NOT EXISTS type VARCHAR(50) NOT NULL DEFAULT 'supplement'");
        $this->addSql('ALTER TABLE ingredient ADD COLUMN IF NOT EXISTS available BOOLEAN NOT NULL DEFAULT TRUE');
        $this->addSql('ALTER TABLE menu ADD COLUMN IF NOT EXISTS main_category_id INT DEFAULT NULL');
        $this->addSql('DO $$ BEGIN IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = \'FK_7D053A93C6C55574\') THEN ALTER TABLE menu ADD CONSTRAINT FK_7D053A93C6C55574 FOREIGN KEY (main_category_id) REFERENCES categorie (id) NOT DEFERRABLE INITIALLY IMMEDIATE; END IF; END; $$');
        $this->addSql('CREATE INDEX IF NOT EXISTS IDX_7D053A93C6C55574 ON menu (main_category_id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE menu DROP CONSTRAINT IF EXISTS FK_7D053A93C6C55574');
        $this->addSql('DROP INDEX IF EXISTS IDX_7D053A93C6C55574');
        $this->addSql('ALTER TABLE menu DROP COLUMN IF EXISTS main_category_id');
        $this->addSql('ALTER TABLE ingredient DROP COLUMN IF EXISTS type');
        $this->addSql('ALTER TABLE ingredient DROP COLUMN IF EXISTS available');
    }
}
