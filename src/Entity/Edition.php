<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_edition')]
#[ORM\UniqueConstraint(name: 'uniq_edition_isbn', columns: ['isbn'])]
#[UniqueEntity(fields: ['isbn'])]
#[ORM\Index(name: 'idx_edition_work', columns: ['work_id'])]
class Edition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'work_id', nullable: false)]
    #[Assert\NotNull]
    private ?Work $work = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 150)]
    private ?string $publisher = null;

    #[ORM\Column(name: 'publication_year')]
    #[Assert\NotNull]
    #[Assert\Range(min: 1000, max: 2100)]
    private ?int $publicationYear = null;

    #[ORM\Column(length: 35)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 35)]
    private ?string $language = null;

    #[ORM\Column(length: 17, nullable: true)]
    #[Assert\Length(max: 17)]
    private ?string $isbn = null;

    #[ORM\Column(name: 'cover_url', length: 255, nullable: true)]
    #[Assert\Url(protocols: ['https'])]
    #[Assert\Length(max: 255)]
    private ?string $coverUrl = null;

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

    public function getPublisher(): ?string
    {
        return $this->publisher;
    }

    public function setPublisher(?string $publisher): self
    {
        $this->publisher = $publisher;

        return $this;
    }

    public function getPublicationYear(): ?int
    {
        return $this->publicationYear;
    }

    public function setPublicationYear(?int $publicationYear): self
    {
        $this->publicationYear = $publicationYear;

        return $this;
    }

    public function getLanguage(): ?string
    {
        return $this->language;
    }

    public function setLanguage(?string $language): self
    {
        $this->language = $language;

        return $this;
    }

    public function getIsbn(): ?string
    {
        return $this->isbn;
    }

    public function setIsbn(?string $isbn): self
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getCoverUrl(): ?string
    {
        return $this->coverUrl;
    }

    public function setCoverUrl(?string $coverUrl): self
    {
        $this->coverUrl = $coverUrl;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s (%s)', $this->work, $this->publisher, $this->publicationYear);
    }
}
