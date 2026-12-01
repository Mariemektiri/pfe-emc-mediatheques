<?php

declare(strict_types=1);

namespace App\Tests;

use App\Circulation\CirculationService;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\SubscriptionPlan;
use App\Entity\Transfer;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;

final class CirculationTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private MockClock $clock;
    private CirculationService $circulation;
    private Work $work;
    private Edition $edition;
    private Site $origin;
    private Site $destination;
    private Copy $copy;
    /** @var list<Member> */
    private array $members = [];

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
        $this->clock = new MockClock('2026-12-02 10:00:00', 'Africa/Casablanca');
        $this->circulation = new CirculationService($this->em, $this->clock);
        $suffix = bin2hex(random_bytes(4));
        $this->origin = (new Site())->setName('Origine '.$suffix)->setAddress('Agadir');
        $this->destination = (new Site())->setName('Destination '.$suffix)->setAddress('Agadir');
        $this->work = (new Work())->setTitle('Œuvre de test '.$suffix)->setType(Work::TYPE_BOOK);
        $this->edition = (new Edition())->setWork($this->work)->setPublisher('Éditeur test')->setPublicationYear(2026)->setLanguage('fr');
        $plan = (new SubscriptionPlan())->setName('Formule '.$suffix)->setMaxLoans(1)->setLoanDays(7);
        foreach ([$this->origin, $this->destination, $this->work, $this->edition, $plan] as $record) {
            $this->em->persist($record);
        }
        for ($index = 0; $index < 3; ++$index) {
            $member = (new Member())->setFirstName('Adhérent')->setLastName('Test '.$index)
                ->setEmail(sprintf('test-%d-%s@mediatheques.example', $index, $suffix))
                ->setSubscriptionPlan($plan)->setHomeSite($this->origin)->setJoinedAt($this->clock->now());
            $this->em->persist($member);
            $this->members[] = $member;
        }
        $this->copy = $this->newCopy();
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        if (isset($this->em) && $this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testLoanUsesPlanDurationAndQuota(): void
    {
        $secondCopy = $this->newCopy();
        $this->em->flush();
        $loan = $this->circulation->checkOut($this->copy, $this->members[0]);
        self::assertSame('2026-12-09 10:00:00', $loan->getDueAt()->format('Y-m-d H:i:s'));
        self::assertSame(Copy::STATUS_ON_LOAN, $this->copy->getStatus());

        $this->expectExceptionMessage('Le plafond de prêts');
        $this->circulation->checkOut($secondCopy, $this->members[0]);
    }

    public function testReturnServesTheFirstRequestAcrossSites(): void
    {
        $loan = $this->circulation->checkOut($this->copy, $this->members[0]);
        $first = $this->circulation->reserve($this->work, $this->members[1], $this->destination);
        $second = $this->circulation->reserve($this->work, $this->members[2], $this->origin);
        self::assertSame(Reservation::STATUS_WAITING, $first->getStatus());
        self::assertSame(Reservation::STATUS_WAITING, $second->getStatus());

        $this->circulation->closeLoan($loan);
        self::assertSame(Reservation::STATUS_IN_TRANSFER, $first->getStatus());
        self::assertNull($first->getHeldUntil());
        self::assertSame(Reservation::STATUS_WAITING, $second->getStatus());
        $transfer = $this->em->getRepository(Transfer::class)->findOneBy(['copy' => $this->copy]);
        self::assertNotNull($transfer);

        $this->circulation->receive($transfer);
        self::assertSame($this->destination, $this->copy->getSite());
        self::assertSame(Copy::STATUS_RESERVED, $this->copy->getStatus());
        self::assertSame('2026-12-05 10:00:00', $first->getHeldUntil()->format('Y-m-d H:i:s'));
        $this->circulation->checkOut($this->copy, $this->members[1]);
        self::assertSame(Reservation::STATUS_FULFILLED, $first->getStatus());
        self::assertNull($first->getAssignedCopy());
    }

    public function testRenewalIsBlockedWhileAReaderIsWaiting(): void
    {
        $loan = $this->circulation->checkOut($this->copy, $this->members[0]);
        $this->circulation->reserve($this->work, $this->members[1], $this->origin);

        $this->expectExceptionMessage('Une réservation attend');
        $this->circulation->renew($loan);
    }

    public function testRenewalAndLateDamagedReturnAreRecorded(): void
    {
        $loan = $this->circulation->checkOut($this->copy, $this->members[0]);
        $this->circulation->renew($loan);
        self::assertSame(1, $loan->getRenewalCount());
        self::assertSame('2026-12-16', $loan->getDueAt()->format('Y-m-d'));
        $this->clock->modify('+15 days');
        $this->circulation->closeLoan($loan, Copy::STATUS_DAMAGED);

        self::assertSame(Copy::STATUS_DAMAGED, $this->copy->getStatus());
        $penalties = $this->em->getRepository(Penalty::class)->findBy(['loan' => $loan], ['amountCents' => 'ASC']);
        self::assertSame([200, 5000], array_map(static fn (Penalty $penalty): ?int => $penalty->getAmountCents(), $penalties));
        $this->circulation->settle($penalties[0]);
        self::assertNotNull($penalties[0]->getSettledAt());
        $this->circulation->changeCondition($this->copy, Copy::STATUS_AVAILABLE);
        self::assertSame(Copy::STATUS_AVAILABLE, $this->copy->getStatus());
    }

    public function testExpiredHoldPassesToNextReaderAndLostCopyCannotCirculate(): void
    {
        $first = $this->circulation->reserve($this->work, $this->members[0], $this->origin);
        $second = $this->circulation->reserve($this->work, $this->members[1], $this->origin);
        $this->clock->modify('+73 hours');
        $loan = $this->circulation->checkOut($this->copy, $this->members[1]);

        self::assertSame(Reservation::STATUS_EXPIRED, $first->getStatus());
        self::assertSame(Reservation::STATUS_FULFILLED, $second->getStatus());
        $this->circulation->closeLoan($loan, Copy::STATUS_LOST);
        self::assertSame(Copy::STATUS_LOST, $this->copy->getStatus());
        self::assertSame(15000, $this->em->getRepository(Penalty::class)->findOneBy(['loan' => $loan])->getAmountCents());

        $this->expectExceptionMessage('Cet exemplaire est indisponible');
        $this->circulation->checkOut($this->copy, $this->members[2]);
    }

    private function newCopy(): Copy
    {
        $copy = (new Copy())->setEdition($this->edition)->setSite($this->origin)->setBarcode(bin2hex(random_bytes(8)));
        $this->em->persist($copy);

        return $copy;
    }
}
