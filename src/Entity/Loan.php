<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'library_loan')]
#[ORM\Index(name: 'idx_loan_copy_returned', columns: ['copy_id', 'returned_at'])]
#[ORM\Index(name: 'idx_loan_member_borrowed', columns: ['member_id', 'borrowed_at'])]
class Loan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'copy_id', nullable: false)]
    #[Assert\NotNull]
    private ?Copy $copy = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: false)]
    #[Assert\NotNull]
    private ?Member $member = null;

    #[ORM\Column(name: 'borrowed_at', type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $borrowedAt = null;

    #[ORM\Column(name: 'due_at', type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $dueAt = null;

    #[ORM\Column(name: 'returned_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $returnedAt = null;

    #[ORM\Column(name: 'renewal_count')]
    #[Assert\NotNull]
    #[Assert\PositiveOrZero]
    private ?int $renewalCount = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCopy(): ?Copy
    {
        return $this->copy;
    }

    public function setCopy(?Copy $copy): self
    {
        $this->copy = $copy;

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

    public function getBorrowedAt(): ?\DateTimeImmutable
    {
        return $this->borrowedAt;
    }

    public function setBorrowedAt(?\DateTimeImmutable $borrowedAt): self
    {
        $this->borrowedAt = $borrowedAt;

        return $this;
    }

    public function getDueAt(): ?\DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function setDueAt(?\DateTimeImmutable $dueAt): self
    {
        $this->dueAt = $dueAt;

        return $this;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeImmutable $returnedAt): self
    {
        $this->returnedAt = $returnedAt;

        return $this;
    }

    public function getRenewalCount(): ?int
    {
        return $this->renewalCount;
    }

    public function setRenewalCount(?int $renewalCount): self
    {
        $this->renewalCount = $renewalCount;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s (%s)', $this->member, $this->copy, $this->borrowedAt?->format('d/m/Y'));
    }
}
