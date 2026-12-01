<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'library_member')]
#[ORM\UniqueConstraint(name: 'uniq_member_email', columns: ['email'])]
#[UniqueEntity(fields: ['email'])]
#[ORM\Index(name: 'idx_member_plan', columns: ['subscription_plan_id'])]
#[ORM\Index(name: 'idx_member_site', columns: ['home_site_id'])]
class Member
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(name: 'first_name', length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $firstName = null;

    #[ORM\Column(name: 'last_name', length: 100)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    private ?string $lastName = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 180)]
    #[Assert\Email]
    private ?string $email = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'subscription_plan_id', nullable: false)]
    #[Assert\NotNull]
    private ?SubscriptionPlan $subscriptionPlan = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'home_site_id', nullable: false)]
    #[Assert\NotNull]
    private ?Site $homeSite = null;

    #[ORM\Column(name: 'joined_at', type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $joinedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): self
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): self
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getSubscriptionPlan(): ?SubscriptionPlan
    {
        return $this->subscriptionPlan;
    }

    public function setSubscriptionPlan(?SubscriptionPlan $subscriptionPlan): self
    {
        $this->subscriptionPlan = $subscriptionPlan;

        return $this;
    }

    public function getHomeSite(): ?Site
    {
        return $this->homeSite;
    }

    public function setHomeSite(?Site $homeSite): self
    {
        $this->homeSite = $homeSite;

        return $this;
    }

    public function getJoinedAt(): ?\DateTimeImmutable
    {
        return $this->joinedAt;
    }

    public function setJoinedAt(?\DateTimeImmutable $joinedAt): self
    {
        $this->joinedAt = $joinedAt;

        return $this;
    }

    public function __toString(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }
}
