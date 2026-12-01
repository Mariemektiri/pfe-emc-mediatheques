<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261201120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Crée les tables du catalogue et de la circulation entre médiathèques.';
    }

    public function isTransactional(): bool
    {
        return false;
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE library_site (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            address VARCHAR(255) NOT NULL,
            UNIQUE INDEX uniq_site_name (name),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE catalog_work (
            id INT AUTO_INCREMENT NOT NULL,
            title VARCHAR(255) NOT NULL,
            type VARCHAR(10) NOT NULL,
            INDEX idx_work_title (title),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE catalog_contributor (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(150) NOT NULL,
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE catalog_contribution (
            id INT AUTO_INCREMENT NOT NULL,
            work_id INT NOT NULL,
            contributor_id INT NOT NULL,
            role VARCHAR(20) NOT NULL,
            UNIQUE INDEX uniq_contribution_work_person_role (work_id, contributor_id, role),
            INDEX idx_contribution_person (contributor_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_catalog_contribution_work_id FOREIGN KEY (work_id) REFERENCES catalog_work (id),
            CONSTRAINT fk_catalog_contribution_contributor_id FOREIGN KEY (contributor_id) REFERENCES catalog_contributor (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE catalog_edition (
            id INT AUTO_INCREMENT NOT NULL,
            work_id INT NOT NULL,
            publisher VARCHAR(150) NOT NULL,
            publication_year INT NOT NULL,
            language VARCHAR(35) NOT NULL,
            isbn VARCHAR(17) DEFAULT NULL,
            UNIQUE INDEX uniq_edition_isbn (isbn),
            INDEX idx_edition_work (work_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_catalog_edition_work_id FOREIGN KEY (work_id) REFERENCES catalog_work (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE catalog_copy (
            id INT AUTO_INCREMENT NOT NULL,
            edition_id INT NOT NULL,
            site_id INT NOT NULL,
            barcode VARCHAR(32) NOT NULL,
            status VARCHAR(20) NOT NULL,
            UNIQUE INDEX uniq_copy_barcode (barcode),
            INDEX idx_copy_edition (edition_id),
            INDEX idx_copy_site (site_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_catalog_copy_edition_id FOREIGN KEY (edition_id) REFERENCES catalog_edition (id),
            CONSTRAINT fk_catalog_copy_site_id FOREIGN KEY (site_id) REFERENCES library_site (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE subscription_plan (
            id INT AUTO_INCREMENT NOT NULL,
            name VARCHAR(100) NOT NULL,
            max_loans INT NOT NULL,
            loan_days INT NOT NULL,
            UNIQUE INDEX uniq_subscription_plan_name (name),
            PRIMARY KEY(id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE library_member (
            id INT AUTO_INCREMENT NOT NULL,
            first_name VARCHAR(100) NOT NULL,
            last_name VARCHAR(100) NOT NULL,
            email VARCHAR(180) NOT NULL,
            subscription_plan_id INT NOT NULL,
            home_site_id INT NOT NULL,
            joined_at DATETIME NOT NULL,
            UNIQUE INDEX uniq_member_email (email),
            INDEX idx_member_plan (subscription_plan_id),
            INDEX idx_member_site (home_site_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_library_member_subscription_plan_id FOREIGN KEY (subscription_plan_id) REFERENCES subscription_plan (id),
            CONSTRAINT fk_library_member_home_site_id FOREIGN KEY (home_site_id) REFERENCES library_site (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE library_loan (
            id INT AUTO_INCREMENT NOT NULL,
            copy_id INT NOT NULL,
            member_id INT NOT NULL,
            borrowed_at DATETIME NOT NULL,
            due_at DATETIME NOT NULL,
            returned_at DATETIME DEFAULT NULL,
            renewal_count INT NOT NULL,
            INDEX idx_loan_copy_returned (copy_id, returned_at),
            INDEX idx_loan_member_borrowed (member_id, borrowed_at),
            PRIMARY KEY(id),
            CONSTRAINT fk_library_loan_copy_id FOREIGN KEY (copy_id) REFERENCES catalog_copy (id),
            CONSTRAINT fk_library_loan_member_id FOREIGN KEY (member_id) REFERENCES library_member (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE library_reservation (
            id INT AUTO_INCREMENT NOT NULL,
            work_id INT NOT NULL,
            member_id INT NOT NULL,
            pickup_site_id INT NOT NULL,
            requested_at DATETIME NOT NULL,
            status VARCHAR(20) NOT NULL,
            held_until DATETIME DEFAULT NULL,
            INDEX idx_reservation_queue (work_id, status, requested_at),
            INDEX idx_reservation_member (member_id),
            INDEX idx_reservation_pickup_site (pickup_site_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_library_reservation_work_id FOREIGN KEY (work_id) REFERENCES catalog_work (id),
            CONSTRAINT fk_library_reservation_member_id FOREIGN KEY (member_id) REFERENCES library_member (id),
            CONSTRAINT fk_library_reservation_pickup_site_id FOREIGN KEY (pickup_site_id) REFERENCES library_site (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE library_penalty (
            id INT AUTO_INCREMENT NOT NULL,
            loan_id INT NOT NULL,
            amount_cents INT NOT NULL,
            reason VARCHAR(255) NOT NULL,
            created_at DATETIME NOT NULL,
            settled_at DATETIME DEFAULT NULL,
            INDEX idx_penalty_loan (loan_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_library_penalty_loan_id FOREIGN KEY (loan_id) REFERENCES library_loan (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');

        $this->addSql('CREATE TABLE library_transfer (
            id INT AUTO_INCREMENT NOT NULL,
            copy_id INT NOT NULL,
            source_site_id INT NOT NULL,
            destination_site_id INT NOT NULL,
            requested_at DATETIME NOT NULL,
            received_at DATETIME DEFAULT NULL,
            INDEX idx_transfer_copy_requested (copy_id, requested_at),
            INDEX idx_transfer_source (source_site_id),
            INDEX idx_transfer_destination (destination_site_id),
            PRIMARY KEY(id),
            CONSTRAINT fk_library_transfer_copy_id FOREIGN KEY (copy_id) REFERENCES catalog_copy (id),
            CONSTRAINT fk_library_transfer_source_site_id FOREIGN KEY (source_site_id) REFERENCES library_site (id),
            CONSTRAINT fk_library_transfer_destination_site_id FOREIGN KEY (destination_site_id) REFERENCES library_site (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE library_transfer');
        $this->addSql('DROP TABLE library_penalty');
        $this->addSql('DROP TABLE library_reservation');
        $this->addSql('DROP TABLE library_loan');
        $this->addSql('DROP TABLE library_member');
        $this->addSql('DROP TABLE subscription_plan');
        $this->addSql('DROP TABLE catalog_copy');
        $this->addSql('DROP TABLE catalog_edition');
        $this->addSql('DROP TABLE catalog_contribution');
        $this->addSql('DROP TABLE catalog_contributor');
        $this->addSql('DROP TABLE catalog_work');
        $this->addSql('DROP TABLE library_site');
    }
}
