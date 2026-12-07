<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the purchases table, the append-only purchase history projected from the domain events';
    }

    /**
     * The primary key is the id of the event the row comes from, so an event delivered twice
     * cannot add a second row. There is no foreign key to machines: the projection only knows
     * events, and the history must outlive the machine.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE purchases (
                id CHAR(36) NOT NULL,
                machine_id CHAR(36) NOT NULL,
                status VARCHAR(16) NOT NULL,
                selector VARCHAR(32) DEFAULT NULL,
                product_name VARCHAR(64) DEFAULT NULL,
                price_cents INT UNSIGNED DEFAULT NULL,
                inserted_coins JSON NOT NULL,
                change_coins JSON NOT NULL,
                occurred_on DATETIME(6) NOT NULL,
                INDEX idx_purchases_machine_occurred_on (machine_id, occurred_on),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE purchases');
    }

    // MySQL commits implicitly after every DDL statement, so a wrapping
    // transaction would only pretend to make this migration atomic.
    public function isTransactional(): bool
    {
        return false;
    }
}
