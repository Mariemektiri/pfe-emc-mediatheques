<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'library_reservation')]
#[ORM\UniqueConstraint(name: 'uniq_reservation_assigned_copy', columns: ['assigned_copy_id'])]
#[ORM\Index(name: 'idx_reservation_queue', columns: ['work_id', 'status', 'requested_at'])]
#[ORM\Index(name: 'idx_reservation_member', columns: ['member_id'])]
#[ORM\Index(name: 'idx_reservation_pickup_site', columns: ['pickup_site_id'])]
class Reservation
{
    public const STATUS_WAITING = 'waiting';
    public const STATUS_IN_TRANSFER = 'in_transfer';
    public const STATUS_HELD = 'held';
    public const STATUS_FULFILLED = 'fulfilled';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_EXPIRED = 'expired';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    #[Assert\NotNull]
    private ?Work $work = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: false)]
    #[Assert\NotNull]
    private ?Member $member = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'pickup_site_id', nullable: false)]
    #[Assert\NotNull]
    private ?Site $pickupSite = null;

    #[ORM\Column(name: 'requested_at', type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $requestedAt = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    #[Assert\Choice([
        self::STATUS_WAITING,
        self::STATUS_IN_TRANSFER,
        self::STATUS_HELD,
        self::STATUS_FULFILLED,
        self::STATUS_CANCELLED,
        self::STATUS_EXPIRED,
    ])]
    private ?string $status = self::STATUS_WAITING;

    #[ORM\Column(name: 'held_until', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $heldUntil = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'assigned_copy_id', nullable: true)]
    private ?Copy $assignedCopy = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getWork(): ?Work
    {
        return $this->work;
    }

    public function setWork(?Work $work): self
    {
        $this->work = $work;

        return $this;
    }

    public function getMember(): ?Member
    {
        return $this->member;
    }

    public function setMember(?Member $member): self
    {
        $this->member = $member;

        return $this;
    }

    public function getPickupSite(): ?Site
    {
        return $this->pickupSite;
    }

    public function setPickupSite(?Site $pickupSite): self
    {
        $this->pickupSite = $pickupSite;

        return $this;
    }

    public function getRequestedAt(): ?\DateTimeImmutable
    {
        return $this->requestedAt;
    }

    public function setRequestedAt(?\DateTimeImmutable $requestedAt): self
    {
        $this->requestedAt = $requestedAt;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getHeldUntil(): ?\DateTimeImmutable
    {
        return $this->heldUntil;
    }

    public function getAssignedCopy(): ?Copy
    {
        return $this->assignedCopy;
    }

    public function setAssignedCopy(?Copy $assignedCopy): self
    {
        $this->assignedCopy = $assignedCopy;

        return $this;
    }

    public function setHeldUntil(?\DateTimeImmutable $heldUntil): self
    {
        $this->heldUntil = $heldUntil;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s', $this->member, $this->work);
    }
}
