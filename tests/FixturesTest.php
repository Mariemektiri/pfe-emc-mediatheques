<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Copy;
use App\Entity\Work;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class FixturesTest extends KernelTestCase
{
    private Connection $database;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->database = self::getContainer()->get(Connection::class);
    }

    public function testBothSitesHaveEveryCatalogFormat(): void
    {
        $distribution = $this->database->fetchAllAssociative(<<<'SQL'
            SELECT c.site_id, w.type, COUNT(*) AS copies
            FROM catalog_copy c
            JOIN catalog_edition e ON e.id = c.edition_id
            JOIN catalog_work w ON w.id = e.work_id
            GROUP BY c.site_id, w.type
            SQL);

        $formatsBySite = [];
        $copyCount = 0;
        foreach ($distribution as $row) {
            $formatsBySite[$row['site_id']][] = $row['type'];
            $copyCount += (int) $row['copies'];
        }

        self::assertCount(2, $formatsBySite);
        self::assertGreaterThanOrEqual(300, $copyCount);
        self::assertGreaterThanOrEqual(200, (int) $this->database->fetchOne('SELECT COUNT(DISTINCT title) FROM catalog_work'));
        self::assertGreaterThanOrEqual(20, (int) $this->database->fetchOne('SELECT COUNT(*) FROM library_member'));

        foreach ($formatsBySite as $formats) {
            self::assertEqualsCanonicalizing([Work::TYPE_BOOK, Work::TYPE_COMIC, Work::TYPE_DVD], $formats);
        }
    }

    public function testActiveLoansMatchTheStatusOfTheirCopies(): void
    {
        self::assertGreaterThan(0, (int) $this->database->fetchOne('SELECT COUNT(*) FROM library_loan WHERE returned_at IS NULL'));
        self::assertGreaterThan(0, (int) $this->database->fetchOne('SELECT COUNT(*) FROM library_loan WHERE returned_at IS NOT NULL'));

        $mismatchedCopies = $this->database->fetchFirstColumn(<<<'SQL'
            SELECT c.barcode
            FROM catalog_copy c
            LEFT JOIN library_loan l ON l.copy_id = c.id AND l.returned_at IS NULL
            GROUP BY c.id, c.barcode, c.status
            HAVING COUNT(l.id) <> CASE WHEN c.status = :onLoan THEN 1 ELSE 0 END
            SQL, ['onLoan' => Copy::STATUS_ON_LOAN]);

        self::assertSame([], $mismatchedCopies, 'Every copy on loan should have exactly one active loan.');
    }

    public function testTransfersShowBothPendingAndReceivedCopies(): void
    {
        self::assertGreaterThan(0, (int) $this->database->fetchOne('SELECT COUNT(*) FROM library_transfer WHERE received_at IS NULL'));
        self::assertGreaterThan(0, (int) $this->database->fetchOne('SELECT COUNT(*) FROM library_transfer WHERE received_at IS NOT NULL'));

        $mismatchedTransfers = $this->database->fetchFirstColumn(<<<'SQL'
            SELECT t.id
            FROM library_transfer t
            JOIN catalog_copy c ON c.id = t.copy_id
            WHERE t.source_site_id = t.destination_site_id
               OR t.received_at < t.requested_at
               OR (t.received_at IS NULL AND (c.site_id <> t.source_site_id OR c.status <> :inTransfer))
            SQL, ['inTransfer' => Copy::STATUS_IN_TRANSFER]);

        self::assertSame([], $mismatchedTransfers, 'A copy in transit should remain recorded at its source site.');
    }
}
