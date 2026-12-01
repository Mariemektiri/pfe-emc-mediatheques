<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261202080000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Associe les réservations actives à un exemplaire unique.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE library_reservation ADD assigned_copy_id INT DEFAULT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_reservation_assigned_copy ON library_reservation (assigned_copy_id)');
        $this->addSql('ALTER TABLE library_reservation ADD CONSTRAINT fk_reservation_assigned_copy FOREIGN KEY (assigned_copy_id) REFERENCES catalog_copy (id)');
        $this->addSql("UPDATE library_reservation SET status = 'waiting', held_until = NULL WHERE status = 'held'");
    }

    public function down(Schema $schema): void
    {
        $this->addSql("UPDATE catalog_copy SET status = 'available' WHERE status = 'reserved'");
        $this->addSql("UPDATE library_reservation SET status = 'waiting', held_until = NULL WHERE status IN ('in_transfer', 'held')");
        $this->addSql('ALTER TABLE library_reservation DROP FOREIGN KEY fk_reservation_assigned_copy');
        $this->addSql('DROP INDEX uniq_reservation_assigned_copy ON library_reservation');
        $this->addSql('ALTER TABLE library_reservation DROP assigned_copy_id');
    }

    public function isTransactional(): bool
    {
        return false;
    }
}
