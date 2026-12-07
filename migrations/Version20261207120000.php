<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261207120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the messenger_messages table where the Doctrine transport queues the domain events';
    }

    /**
     * The table the Doctrine transport of Symfony Messenger 7.4 expects (auto_setup=0 keeps it
     * from creating it on its own). The index name is the one Doctrine generates, so comparing
     * this table with the schema of the transport finds no difference.
     */
    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE messenger_messages (
                id BIGINT AUTO_INCREMENT NOT NULL,
                body LONGTEXT NOT NULL,
                headers LONGTEXT NOT NULL,
                queue_name VARCHAR(190) NOT NULL,
                created_at DATETIME NOT NULL,
                available_at DATETIME NOT NULL,
                delivered_at DATETIME DEFAULT NULL,
                INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id),
                PRIMARY KEY (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE messenger_messages');
    }

    // MySQL commits implicitly after every DDL statement, so a wrapping
    // transaction would only pretend to make this migration atomic.
    public function isTransactional(): bool
    {
        return false;
    }
}
