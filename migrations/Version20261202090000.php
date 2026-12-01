<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Ajoute les comptes du personnel et des adhérents.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE app_account (
            id INT AUTO_INCREMENT NOT NULL,
            member_id INT DEFAULT NULL,
            email VARCHAR(180) NOT NULL,
            role VARCHAR(30) NOT NULL,
            password VARCHAR(255) NOT NULL,
            UNIQUE INDEX uniq_account_email (email),
            UNIQUE INDEX UNIQ_906BD6E97597D3FE (member_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_account_member FOREIGN KEY (member_id) REFERENCES library_member (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE app_account');
    }
}
