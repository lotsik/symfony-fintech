<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version00000000000002 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create credits table with one active credit per client';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE credits (id INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL, client_id INTEGER NOT NULL, status VARCHAR(255) NOT NULL, amount INTEGER NOT NULL, duration INTEGER NOT NULL, payment_method VARCHAR(255) NOT NULL)');
        $this->addSql("CREATE UNIQUE INDEX uniq_credits_active_client ON credits (client_id) WHERE status IN ('created', 'pending')");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE credits');
    }
}
