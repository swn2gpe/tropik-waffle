<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260317100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Création des tables commande et commande_item';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE commande (
            id SERIAL NOT NULL,
            user_id INT DEFAULT NULL,
            status VARCHAR(50) NOT NULL DEFAULT \'confirmed\',
            mode VARCHAR(50) NOT NULL DEFAULT \'emporter\',
            total DOUBLE PRECISION NOT NULL DEFAULT 0,
            delivery_fee DOUBLE PRECISION NOT NULL DEFAULT 0.99,
            promo_code VARCHAR(30) DEFAULT NULL,
            discount DOUBLE PRECISION NOT NULL DEFAULT 0,
            created_at TIMESTAMP(0) WITHOUT TIME ZONE NOT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_6AAFC921A76ED395 ON commande (user_id)');
        $this->addSql('ALTER TABLE commande ADD CONSTRAINT FK_commande_user FOREIGN KEY (user_id) REFERENCES utilisateur (id) ON DELETE SET NULL NOT DEFERRABLE INITIALLY IMMEDIATE');

        $this->addSql('CREATE TABLE commande_item (
            id SERIAL NOT NULL,
            order_id INT NOT NULL,
            product_name VARCHAR(255) NOT NULL,
            product_image VARCHAR(255) DEFAULT NULL,
            unit_price DOUBLE PRECISION NOT NULL,
            quantity INT NOT NULL,
            extras JSON DEFAULT NULL,
            removed JSON DEFAULT NULL,
            PRIMARY KEY(id)
        )');
        $this->addSql('CREATE INDEX IDX_commande_item_order ON commande_item (order_id)');
        $this->addSql('ALTER TABLE commande_item ADD CONSTRAINT FK_commande_item_order FOREIGN KEY (order_id) REFERENCES commande (id) ON DELETE CASCADE NOT DEFERRABLE INITIALLY IMMEDIATE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE commande_item DROP CONSTRAINT FK_commande_item_order');
        $this->addSql('DROP TABLE commande_item');
        $this->addSql('ALTER TABLE commande DROP CONSTRAINT FK_commande_user');
        $this->addSql('DROP TABLE commande');
    }
}
