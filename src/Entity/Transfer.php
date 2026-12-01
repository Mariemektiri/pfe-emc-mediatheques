<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'library_transfer')]
#[ORM\Index(name: 'idx_transfer_copy_requested', columns: ['copy_id', 'requested_at'])]
#[ORM\Index(name: 'idx_transfer_source', columns: ['source_site_id'])]
#[ORM\Index(name: 'idx_transfer_destination', columns: ['destination_site_id'])]
class Transfer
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
    #[ORM\JoinColumn(name: 'source_site_id', nullable: false)]
    #[Assert\NotNull]
    private ?Site $sourceSite = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'destination_site_id', nullable: false)]
    #[Assert\NotNull]
    private ?Site $destinationSite = null;

    #[ORM\Column(name: 'requested_at', type: 'datetime_immutable')]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $requestedAt = null;

    #[ORM\Column(name: 'received_at', type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $receivedAt = null;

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

    public function getSourceSite(): ?Site
    {
        return $this->sourceSite;
    }

    public function setSourceSite(?Site $sourceSite): self
    {
        $this->sourceSite = $sourceSite;

        return $this;
    }

    public function getDestinationSite(): ?Site
    {
        return $this->destinationSite;
    }

    public function setDestinationSite(?Site $destinationSite): self
    {
        $this->destinationSite = $destinationSite;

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

    public function getReceivedAt(): ?\DateTimeImmutable
    {
        return $this->receivedAt;
    }

    public function setReceivedAt(?\DateTimeImmutable $receivedAt): self
    {
        $this->receivedAt = $receivedAt;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s — %s vers %s', $this->copy, $this->sourceSite, $this->destinationSite);
    }
}
