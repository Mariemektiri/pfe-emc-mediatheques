<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'catalog_copy')]
#[ORM\UniqueConstraint(name: 'uniq_copy_barcode', columns: ['barcode'])]
#[UniqueEntity(fields: ['barcode'])]
#[ORM\Index(name: 'idx_copy_edition', columns: ['edition_id'])]
#[ORM\Index(name: 'idx_copy_site', columns: ['site_id'])]
class Copy
{
    public const STATUS_AVAILABLE = 'available';
    public const STATUS_ON_LOAN = 'on_loan';
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_IN_TRANSFER = 'in_transfer';
    public const STATUS_LOST = 'lost';
    public const STATUS_DAMAGED = 'damaged';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'edition_id', nullable: false)]
    #[Assert\NotNull]
    private ?Edition $edition = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'site_id', nullable: false)]
    #[Assert\NotNull]
    private ?Site $site = null;

    #[ORM\Column(length: 32)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 32)]
    private ?string $barcode = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 20)]
    #[Assert\Choice([
        self::STATUS_AVAILABLE,
        self::STATUS_ON_LOAN,
        self::STATUS_RESERVED,
        self::STATUS_IN_TRANSFER,
        self::STATUS_LOST,
        self::STATUS_DAMAGED,
    ])]
    private ?string $status = self::STATUS_AVAILABLE;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEdition(): ?Edition
    {
        return $this->edition;
    }

    public function setEdition(?Edition $edition): self
    {
        $this->edition = $edition;

        return $this;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }

    public function setSite(?Site $site): self
    {
        $this->site = $site;

        return $this;
    }

    public function getBarcode(): ?string
    {
        return $this->barcode;
    }

    public function setBarcode(?string $barcode): self
    {
        $this->barcode = $barcode;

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

    public function __toString(): string
    {
        return sprintf('%s — %s', $this->barcode, $this->edition?->getWork());
    }
}
