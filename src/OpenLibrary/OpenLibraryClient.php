<?php

declare(strict_types=1);

namespace App\OpenLibrary;

use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenLibraryClient
{
    private const ENDPOINT = 'https://openlibrary.org/api/books';

    public function __construct(
        private readonly HttpClientInterface $client,
        #[Autowire(service: 'cache.app')]
        private readonly CacheItemPoolInterface $cache,
        #[Autowire(service: 'limiter.open_library')]
        private readonly RateLimiterFactory $openLibraryLimiter,
        #[Autowire(env: 'OPEN_LIBRARY_USER_AGENT')]
        private readonly string $userAgent,
    ) {
    }

    /**
     * @param list<string> $isbnList
     *
     * @return array<int|string, BookMetadata|null>
     */
    public function lookup(array $isbnList): array
    {
        if (count($isbnList) > Isbn::MAX_BATCH_SIZE) {
            throw new \InvalidArgumentException('Le lot est limité à dix ISBN.');
        }

        $results = [];
        $misses = [];
        foreach ($isbnList as $isbn) {
            if (Isbn::normalize($isbn) !== $isbn) {
                throw new \InvalidArgumentException('La recherche requiert des ISBN-13 valides.');
            }
            $item = $this->cache->getItem('open_library_book_v1_'.$isbn);
            $results[$isbn] = $item->get();
            if (!$item->isHit()) {
                $misses[$isbn] = $item;
            }
        }

        if ($misses === []) {
            return $results;
        }

        $keys = array_map(static fn (int|string $isbn): string => 'ISBN:'.$isbn, array_keys($misses));
        $payload = $this->fetch($keys);

        foreach ($misses as $isbn => $item) {
            $data = $payload['ISBN:'.$isbn] ?? null;
            $metadata = is_array($data) ? $this->map((string) $isbn, $data) : null;
            $results[$isbn] = $metadata;
            $this->cache->save($item->set($metadata)->expiresAfter($metadata === null ? 900 : 86_400));
        }

        return $results;
    }

    /**
     * @param list<string> $keys
     *
     * @return array<string, mixed>
     */
    private function fetch(array $keys): array
    {
        if (!$this->openLibraryLimiter->create('catalogue')->consume()->isAccepted()) {
            throw new LookupException('Patientez un instant avant de relancer la recherche.');
        }

        try {
            $response = $this->client->request('GET', self::ENDPOINT, [
                'query' => ['bibkeys' => implode(',', $keys), 'jscmd' => 'data', 'format' => 'json'],
                'headers' => ['Accept' => 'application/json', 'User-Agent' => $this->userAgent],
                'timeout' => 4.0,
                'max_duration' => 8.0,
                'max_redirects' => 0,
            ]);

            $status = $response->getStatusCode();
            if ($status === 429) {
                throw new LookupException('Open Library reçoit trop de demandes. Réessayez dans un moment.');
            }
            if ($status !== 200) {
                throw new LookupException('Open Library est indisponible. Réessayez dans un moment.');
            }

            return $response->toArray(false);
        } catch (TransportExceptionInterface|DecodingExceptionInterface $exception) {
            throw new LookupException('Impossible de lire la réponse d’Open Library. Réessayez dans un moment.', 0, $exception);
        }
    }

    /**
     * @param array<string, mixed> $data
     */
    private function map(string $isbn, array $data): BookMetadata
    {
        $authors = [];
        foreach (is_array($data['authors'] ?? null) ? $data['authors'] : [] as $author) {
            $name = is_array($author) ? $this->text($author['name'] ?? null) : null;
            if ($name !== null) {
                $authors[] = $name;
            }
        }

        $date = $this->text($data['publish_date'] ?? null);
        $year = $date !== null && preg_match('/\b(1[0-9]{3}|20[0-9]{2}|2100)\b/', $date, $match) === 1 ? (int) $match[1] : null;

        $cover = is_array($data['cover'] ?? null) ? $data['cover'] : [];
        $coverUrl = $this->text($cover['medium'] ?? $cover['small'] ?? $cover['large'] ?? null);
        if ($coverUrl !== null && preg_match('~^https?://covers\.openlibrary\.org/b/id/[0-9]+-[SML]\.jpg$~D', $coverUrl) === 1) {
            $coverUrl = 'https:'.substr($coverUrl, strpos($coverUrl, ':') + 1);
        } else {
            $coverUrl = null;
        }

        $publishers = is_array($data['publishers'] ?? null) ? $data['publishers'] : [];
        $publisher = is_array($publishers[0] ?? null) ? $this->text($publishers[0]['name'] ?? null) : null;
        $languages = is_array($data['languages'] ?? null) ? $data['languages'] : [];
        $language = $this->text($languages[0] ?? null);

        return new BookMetadata($isbn, $this->text($data['title'] ?? null), array_values(array_unique($authors)), $publisher, $year, $language, $coverUrl);
    }

    private function text(mixed $value): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = preg_replace('/\s+/u', ' ', trim($value));

        return $value === '' ? null : $value;
    }
}
