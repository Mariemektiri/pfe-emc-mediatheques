<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_contribution')]
#[ORM\UniqueConstraint(name: 'uniq_contribution_work_person_role', columns: ['work_id', 'contributor_id', 'role'])]
#[UniqueEntity(fields: ['work', 'contributor', 'role'])]
#[ORM\Index(name: 'idx_contribution_person', columns: ['contributor_id'])]
class Contribution
{
    public const ROLE_AUTHOR = 'author';
    public const ROLE_TRANSLATOR = 'translator';
    public const ROLE_ILLUSTRATOR = 'illustrator';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    #[Assert\NotNull]
    private ?Work $work = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'contributor_id', nullable: false)]
    #[Assert\NotNull]
    private ?Contributor $contributor = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    #[Assert\Choice([
        self::ROLE_AUTHOR,
        self::ROLE_TRANSLATOR,
        self::ROLE_ILLUSTRATOR,
    ])]
    private ?string $role = self::ROLE_AUTHOR;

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

    public function getContributor(): ?Contributor
    {
        return $this->contributor;
    }

    public function setContributor(?Contributor $contributor): self
    {
        $this->contributor = $contributor;

        return $this;
    }

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(?string $role): self
    {
        $this->role = $role;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s', $this->work, $this->contributor);
    }
}
