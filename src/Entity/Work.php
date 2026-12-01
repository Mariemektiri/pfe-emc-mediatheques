<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_work')]
#[ORM\Index(name: 'idx_work_title', columns: ['title'])]
class Work
{
    public const TYPE_BOOK = 'book';
    public const TYPE_COMIC = 'comic';
    public const TYPE_DVD = 'dvd';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $title = null;

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 10)]
    #[Assert\Choice([
        self::TYPE_BOOK,
        self::TYPE_COMIC,
        self::TYPE_DVD,
    ])]
    private ?string $type = self::TYPE_BOOK;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(?string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function __toString(): string
    {
        return $this->title ?? 'Nouvelle œuvre';
    }
}
