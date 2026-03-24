<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260317120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create review table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE IF NOT EXISTS review (
            id SERIAL PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES utilisateur(id),
            related_order_id INTEGER NOT NULL REFERENCES commande(id),
            item_name VARCHAR(255) NOT NULL,
            rating INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
            comment TEXT DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT NOW()
        )');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE IF EXISTS review');
    }
}
