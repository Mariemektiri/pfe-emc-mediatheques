<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'subscription_plan')]
#[ORM\UniqueConstraint(name: 'uniq_subscription_plan_name', columns: ['name'])]
#[UniqueEntity(fields: ['name'])]
class SubscriptionPlan
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $name = null;

    #[ORM\Column(name: 'max_loans')]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $maxLoans = null;

    #[ORM\Column(name: 'loan_days')]
    #[Assert\NotNull]
    #[Assert\Positive]
    private ?int $loanDays = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getMaxLoans(): ?int
    {
        return $this->maxLoans;
    }

    public function setMaxLoans(?int $maxLoans): self
    {
        $this->maxLoans = $maxLoans;

        return $this;
    }

    public function getLoanDays(): ?int
    {
        return $this->loanDays;
    }

    public function setLoanDays(?int $loanDays): self
    {
        $this->loanDays = $loanDays;

        return $this;
    }

    public function __toString(): string
    {
        return $this->name ?? 'Nouvelle formule';
    }
}
