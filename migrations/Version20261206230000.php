<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261206230000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the machines and machine_items tables for the vending machine aggregate';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE machines (
                id CHAR(36) NOT NULL,
                available_change JSON NOT NULL,
                inserted_coins JSON NOT NULL,
                version INT UNSIGNED NOT NULL,
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);

        $this->addSql(<<<'SQL'
            CREATE TABLE machine_items (
                machine_id CHAR(36) NOT NULL,
                selector VARCHAR(32) NOT NULL,
                name VARCHAR(64) NOT NULL,
                price_cents INT UNSIGNED NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                position SMALLINT UNSIGNED NOT NULL,
                PRIMARY KEY (machine_id, selector),
                CONSTRAINT fk_machine_items_machine FOREIGN KEY (machine_id) REFERENCES machines (id) ON DELETE CASCADE
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE machine_items');
        $this->addSql('DROP TABLE machines');
    }

    // MySQL commits implicitly after every DDL statement, so a wrapping
    // transaction would only pretend to make this migration atomic.
    public function isTransactional(): bool
    {
        return false;
    }
}
