<?php

declare(strict_types=1);

namespace App\Circulation;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\Work;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Psr\Clock\ClockInterface;

final class CirculationService
{
    private const OPEN_RESERVATIONS = [Reservation::STATUS_WAITING, Reservation::STATUS_IN_TRANSFER, Reservation::STATUS_HELD];

    public function __construct(private readonly EntityManagerInterface $em, private readonly ClockInterface $clock)
    {
    }

    public function checkOut(Copy $copy, Member $member): Loan
    {
        $work = $copy->getEdition()->getWork();

        return $this->withinWork($work, function (\DateTimeImmutable $now) use ($copy, $member, $work): Loan {
            // Lock the member before reading loan counts. Separate works share the same quota.
            $this->em->refresh($member, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
            $plan = $member->getSubscriptionPlan();
            $loans = $this->em->getRepository(Loan::class);

            if ($loans->count(['member' => $member, 'returnedAt' => null]) >= $plan->getMaxLoans()) {
                throw new DomainException('Le plafond de prêts de cet adhérent est atteint.');
            }

            $this->allocate($work, $now);
            $hold = $this->em->getRepository(Reservation::class)->findOneBy(['assignedCopy' => $copy, 'status' => Reservation::STATUS_HELD]);
            if ($copy->getStatus() === Copy::STATUS_RESERVED && $hold?->getMember() !== $member) {
                throw new DomainException('Cet exemplaire est réservé à un autre adhérent.');
            }

            if (!in_array($copy->getStatus(), [Copy::STATUS_AVAILABLE, Copy::STATUS_RESERVED], true)
                || $loans->findOneBy(['copy' => $copy, 'returnedAt' => null]) !== null) {
                throw new DomainException('Cet exemplaire est indisponible.');
            }

            $hold?->setStatus(Reservation::STATUS_FULFILLED)->setAssignedCopy(null)->setHeldUntil(null);
            $copy->setStatus(Copy::STATUS_ON_LOAN);
            $loan = (new Loan())->setCopy($copy)->setMember($member)->setBorrowedAt($now)
                ->setDueAt($now->modify(sprintf('+%d days', $plan->getLoanDays())));
            $this->em->persist($loan);

            return $loan;
        });
    }

    public function reserve(Work $work, Member $member, Site $pickupSite): Reservation
    {
        return $this->withinWork($work, function (\DateTimeImmutable $now) use ($work, $member, $pickupSite): Reservation {
            $this->expireHolds($work, $now);
            $this->em->flush();
            $existing = $this->em->getRepository(Reservation::class)->findOneBy([
                'work' => $work, 'member' => $member, 'status' => self::OPEN_RESERVATIONS,
            ]);
            if ($existing !== null) {
                throw new DomainException('Cet adhérent a déjà une réservation active pour cette œuvre.');
            }

            $reservation = (new Reservation())->setWork($work)->setMember($member)
                ->setPickupSite($pickupSite)->setRequestedAt($now);
            $this->em->persist($reservation);
            $this->allocate($work, $now);

            return $reservation;
        });
    }

    public function renew(Loan $loan): void
    {
        $work = $loan->getCopy()->getEdition()->getWork();
        $this->withinWork($work, function (\DateTimeImmutable $now) use ($loan, $work): void {
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
            $this->requireOpenLoan($loan);
            if ($loan->getDueAt() <= $now || $loan->getRenewalCount() >= 1) {
                throw new DomainException('Une seule prolongation est possible, avant l’échéance.');
            }

            if ($this->em->getRepository(Reservation::class)->count([
                'work' => $work, 'status' => [Reservation::STATUS_WAITING, Reservation::STATUS_IN_TRANSFER],
            ]) > 0) {
                throw new DomainException('Une réservation attend cette œuvre.');
            }

            $days = $loan->getMember()->getSubscriptionPlan()->getLoanDays();
            $loan->setRenewalCount($loan->getRenewalCount() + 1)->setDueAt($loan->getDueAt()->modify(sprintf('+%d days', $days)));
        });
    }

    public function closeLoan(Loan $loan, string $condition = Copy::STATUS_AVAILABLE): void
    {
        $copy = $loan->getCopy();
        $work = $copy->getEdition()->getWork();
        $this->withinWork($work, function (\DateTimeImmutable $now) use ($loan, $copy, $work, $condition): void {
            $this->requireInventoryCondition($condition);
            $this->em->refresh($loan, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
            $this->requireOpenLoan($loan);
            $loan->setReturnedAt($now);
            $copy->setStatus($condition);
            $lateSeconds = $now->getTimestamp() - $loan->getDueAt()->getTimestamp();
            if ($lateSeconds > 0) {
                $days = (int) ceil($lateSeconds / 86400);
                $this->addPenalty($loan, min(5000, 200 * $days), 'Retard de retour', $now);
            }

            if ($condition !== Copy::STATUS_AVAILABLE) {
                $lost = $condition === Copy::STATUS_LOST;
                $this->addPenalty($loan, $lost ? 15000 : 5000, $lost ? 'Exemplaire perdu' : 'Exemplaire abîmé', $now);
            }

            $this->allocate($work, $now);
        });
    }

    public function cancel(Reservation $reservation): void
    {
        $work = $reservation->getWork();
        $this->withinWork($work, function (\DateTimeImmutable $now) use ($reservation, $work): void {
            $this->em->refresh($reservation, LockMode::PESSIMISTIC_WRITE);
            if (!in_array($reservation->getStatus(), self::OPEN_RESERVATIONS, true)) {
                throw new DomainException('Cette réservation est déjà clôturée.');
            }

            $this->release($reservation, Reservation::STATUS_CANCELLED);
            $this->allocate($work, $now);
        });
    }

    public function transfer(Copy $copy, Site $destination): Transfer
    {
        $work = $copy->getEdition()->getWork();

        return $this->withinWork($work, function (\DateTimeImmutable $now) use ($copy, $destination, $work): Transfer {
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
            $this->allocate($work, $now);
            if ($copy->getStatus() !== Copy::STATUS_AVAILABLE || $copy->getSite() === $destination) {
                throw new DomainException('Le transfert exige un exemplaire disponible et deux sites distincts.');
            }

            return $this->startTransfer($copy, $destination, $now);
        });
    }

    public function receive(Transfer $transfer): void
    {
        $copy = $transfer->getCopy();
        $work = $copy->getEdition()->getWork();
        $this->withinWork($work, function (\DateTimeImmutable $now) use ($transfer, $copy, $work): void {
            $this->em->refresh($transfer, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
            if ($transfer->getReceivedAt() !== null || $copy->getStatus() !== Copy::STATUS_IN_TRANSFER) {
                throw new DomainException('Ce transfert n’est plus en cours.');
            }

            $transfer->setReceivedAt($now);
            $copy->setSite($transfer->getDestinationSite())->setStatus(Copy::STATUS_AVAILABLE);
            $reservation = $this->em->getRepository(Reservation::class)->findOneBy(['assignedCopy' => $copy, 'status' => Reservation::STATUS_IN_TRANSFER]);
            if ($reservation !== null) {
                $this->hold($reservation, $copy, $now);
            }

            $this->allocate($work, $now);
        });
    }

    public function changeCondition(Copy $copy, string $condition): void
    {
        $work = $copy->getEdition()->getWork();
        $this->withinWork($work, function (\DateTimeImmutable $now) use ($copy, $work, $condition): void {
            $this->requireInventoryCondition($condition);
            $this->em->refresh($copy, LockMode::PESSIMISTIC_WRITE);
            $this->requireInventoryCondition($copy->getStatus());
            $copy->setStatus($condition);
            $this->allocate($work, $now);
        });
    }

    public function settle(Penalty $penalty): void
    {
        $this->withinWork($penalty->getLoan()->getCopy()->getEdition()->getWork(), function (\DateTimeImmutable $now) use ($penalty): void {
            $this->em->refresh($penalty, LockMode::PESSIMISTIC_WRITE);
            $penalty->setSettledAt($penalty->getSettledAt() ?? $now);
        });
    }

    private function withinWork(Work $work, callable $operation): mixed
    {
        try {
            return $this->em->getConnection()->transactional(function () use ($work, $operation): mixed {
                $this->em->lock($work, LockMode::PESSIMISTIC_WRITE);
                $result = $operation($this->clock->now());
                $this->em->flush();

                return $result;
            });
        } catch (\Throwable $error) {
            $this->em->clear();
            throw $error;
        }
    }

    private function allocate(Work $work, \DateTimeImmutable $now): void
    {
        $this->expireHolds($work, $now);
        $this->em->flush();
        $waiting = $this->em->getRepository(Reservation::class)->findBy(
            ['work' => $work, 'status' => Reservation::STATUS_WAITING],
            ['requestedAt' => 'ASC', 'id' => 'ASC'],
        );
        if ($waiting === []) {
            return;
        }

        $copies = $this->em->createQueryBuilder()->select('c')->from(Copy::class, 'c')
            ->join('c.edition', 'e')->andWhere('e.work = :work')->andWhere('c.status = :available')
            ->setParameter('work', $work)->setParameter('available', Copy::STATUS_AVAILABLE)
            ->orderBy('c.id', 'ASC')->getQuery()->getResult();
        foreach ($waiting as $reservation) {
            $index = array_key_first($copies);
            if ($index === null) {
                break;
            }

            foreach ($copies as $key => $candidate) {
                if ($candidate->getSite() === $reservation->getPickupSite()) {
                    $index = $key;
                    break;
                }
            }

            $copy = $copies[$index];
            unset($copies[$index]);
            $reservation->setAssignedCopy($copy);
            if ($copy->getSite() === $reservation->getPickupSite()) {
                $this->hold($reservation, $copy, $now);
            } else {
                $reservation->setStatus(Reservation::STATUS_IN_TRANSFER);
                $this->startTransfer($copy, $reservation->getPickupSite(), $now);
            }
        }

        $this->em->flush();
    }

    private function expireHolds(Work $work, \DateTimeImmutable $now): void
    {
        foreach ($this->em->getRepository(Reservation::class)->findBy(['work' => $work, 'status' => Reservation::STATUS_HELD]) as $hold) {
            if ($hold->getHeldUntil() !== null && $hold->getHeldUntil() <= $now) {
                $this->release($hold, Reservation::STATUS_EXPIRED);
            }
        }
    }

    private function release(Reservation $reservation, string $status): void
    {
        if ($reservation->getStatus() === Reservation::STATUS_HELD) {
            $reservation->getAssignedCopy()?->setStatus(Copy::STATUS_AVAILABLE);
        }

        $reservation->setStatus($status)->setAssignedCopy(null)->setHeldUntil(null);
    }

    private function hold(Reservation $reservation, Copy $copy, \DateTimeImmutable $now): void
    {
        $copy->setStatus(Copy::STATUS_RESERVED);
        $reservation->setStatus(Reservation::STATUS_HELD)->setHeldUntil($now->add(new \DateInterval('PT72H')));
    }

    private function startTransfer(Copy $copy, Site $destination, \DateTimeImmutable $now): Transfer
    {
        $copy->setStatus(Copy::STATUS_IN_TRANSFER);
        $transfer = (new Transfer())->setCopy($copy)->setSourceSite($copy->getSite())
            ->setDestinationSite($destination)->setRequestedAt($now);
        $this->em->persist($transfer);

        return $transfer;
    }

    private function addPenalty(Loan $loan, int $amount, string $reason, \DateTimeImmutable $now): void
    {
        $this->em->persist((new Penalty())->setLoan($loan)->setAmountCents($amount)->setReason($reason)->setCreatedAt($now));
    }

    private function requireOpenLoan(Loan $loan): void
    {
        if ($loan->getReturnedAt() !== null) {
            throw new DomainException('Ce prêt est déjà clôturé.');
        }
    }

    private function requireInventoryCondition(string $condition): void
    {
        if (!in_array($condition, [Copy::STATUS_AVAILABLE, Copy::STATUS_LOST, Copy::STATUS_DAMAGED], true)) {
            throw new DomainException('Un exemplaire en circulation ne peut pas être modifié directement.');
        }
    }
}
