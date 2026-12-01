<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
#[ORM\Table(name: 'app_account')]
#[ORM\UniqueConstraint(name: 'uniq_account_email', columns: ['email'])]
#[UniqueEntity(fields: ['email'])]
#[UniqueEntity(fields: ['member'], ignoreNull: true)]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_MEMBER = 'ROLE_MEMBER';
    public const ROLE_LIBRARIAN = 'ROLE_LIBRARIAN';
    public const ROLE_ADMIN = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    private ?string $email = null;

    #[ORM\Column(length: 30)]
    #[Assert\Choice(choices: [self::ROLE_MEMBER, self::ROLE_LIBRARIAN, self::ROLE_ADMIN])]
    private string $role = self::ROLE_MEMBER;

    #[ORM\Column(length: 255)]
    private ?string $password = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(name: 'member_id', nullable: true)]
    private ?Member $member = null;

    #[Assert\Length(min: 12, max: 72, countUnit: Assert\Length::COUNT_BYTES)]
    private ?string $plainPassword = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email ?? '';
    }

    public function getRoles(): array
    {
        return [$this->role];
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): self
    {
        $this->plainPassword = '' === $plainPassword ? null : $plainPassword;

        return $this;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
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

    #[Assert\Callback]
    public function validateAccount(ExecutionContextInterface $context): void
    {
        if ((self::ROLE_MEMBER === $this->role) !== (null !== $this->member)) {
            $context->buildViolation('Un compte adhérent doit être associé à une fiche adhérent. Les comptes du personnel ont une fiche de compte seule.')
                ->atPath('member')
                ->addViolation();
        }

        if (null === $this->password && null === $this->plainPassword) {
            $context->buildViolation('Saisissez un mot de passe pour le nouveau compte.')
                ->atPath('plainPassword')
                ->addViolation();
        }
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        unset($data["\0".self::class."\0member"], $data["\0".self::class."\0plainPassword"]);
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password ?? '');

        return $data;
    }

    public function __toString(): string
    {
        return $this->getUserIdentifier();
    }
}
