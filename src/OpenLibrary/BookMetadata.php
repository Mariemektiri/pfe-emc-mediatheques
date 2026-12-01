<?php

declare(strict_types=1);

namespace App\OpenLibrary;

use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[Exclude]
final readonly class BookMetadata
{
    /**
     * @param list<string> $authors
     */
    public function __construct(
        public string $isbn,
        public ?string $title,
        public array $authors,
        public ?string $publisher,
        public ?int $publicationYear,
        public ?string $language,
        public ?string $coverUrl,
    ) {
    }
}
