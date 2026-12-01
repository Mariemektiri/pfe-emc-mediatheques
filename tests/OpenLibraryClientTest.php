<?php

declare(strict_types=1);

namespace App\Tests;

use App\OpenLibrary\Isbn;
use App\OpenLibrary\LookupException;
use App\OpenLibrary\OpenLibraryClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class OpenLibraryClientTest extends TestCase
{
    private const ISBN_FOUND = '9780140328721';
    private const ISBN_MISSING = '9780385472579';
    private const USER_AGENT = 'MediathequesPFE-Test/1.0';

    public function testNormalizesChecksummedIdentifiersAndRemovesDuplicates(): void
    {
        self::assertSame([self::ISBN_FOUND, self::ISBN_MISSING], Isbn::parseList("0-140-32872-6\r\n".self::ISBN_FOUND.', 0385472579'));
        self::assertSame('9780975229804', Isbn::normalize('0-9752298-0-x'));
        self::assertNull(Isbn::normalize('9780140328722'));
        self::assertNull(Isbn::normalize('9790000000001'));

        $this->expectException(\InvalidArgumentException::class);
        Isbn::parseList('1234567890');
    }

    public function testBatchesRequestsAndCachesRecordsAndMisses(): void
    {
        $calls = 0;
        $transport = new MockHttpClient(function (string $method, string $url, array $options) use (&$calls): MockResponse {
            ++$calls;
            self::assertSame('GET', $method);
            self::assertSame('openlibrary.org', parse_url($url, PHP_URL_HOST));
            self::assertSame('/api/books', parse_url($url, PHP_URL_PATH));
            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            self::assertSame([
                'bibkeys' => 'ISBN:'.self::ISBN_FOUND.',ISBN:'.self::ISBN_MISSING,
                'jscmd' => 'data',
                'format' => 'json',
            ], $query);
            self::assertContains('User-Agent: '.self::USER_AGENT, $options['headers']);
            self::assertSame(0, $options['max_redirects']);
            self::assertSame(8.0, $options['max_duration']);

            return new MockResponse(json_encode([
                'ISBN:'.self::ISBN_FOUND => [
                    'title' => 'Fantastic Mr. Fox',
                    'authors' => [['name' => 'Roald Dahl'], ['name' => 'Roald Dahl']],
                    'publishers' => [['name' => 'Puffin Books']],
                    'publish_date' => 'October 1988',
                    'cover' => ['medium' => 'http://covers.openlibrary.org/b/id/4507601-M.jpg'],
                ],
            ], JSON_THROW_ON_ERROR));
        });

        $client = $this->client($transport, 1);
        $results = $client->lookup([self::ISBN_FOUND, self::ISBN_MISSING]);
        $record = $results[self::ISBN_FOUND];
        self::assertNotNull($record);
        self::assertSame('Fantastic Mr. Fox', $record->title);
        self::assertSame(['Roald Dahl'], $record->authors);
        self::assertSame('Puffin Books', $record->publisher);
        self::assertSame(1988, $record->publicationYear);
        self::assertNull($record->language);
        self::assertSame('https://covers.openlibrary.org/b/id/4507601-M.jpg', $record->coverUrl);
        self::assertNull($results[self::ISBN_MISSING]);

        self::assertEquals($results, $client->lookup([self::ISBN_FOUND, self::ISBN_MISSING]));
        self::assertSame(1, $calls);
    }

    public function testLocalThrottlePreventsAnotherProviderRequest(): void
    {
        $transport = new MockHttpClient(new MockResponse('{}'));
        $client = $this->client($transport, 1);
        $client->lookup([self::ISBN_FOUND]);

        $this->expectException(LookupException::class);
        $this->expectExceptionMessage('Patientez');
        $client->lookup([self::ISBN_MISSING]);
    }

    public function testProviderThrottleDoesNotPoisonTheCache(): void
    {
        $transport = new MockHttpClient([
            new MockResponse('Too Many Requests', ['http_code' => 429]),
            new MockResponse('{}'),
        ]);
        $client = $this->client($transport);

        try {
            $client->lookup([self::ISBN_FOUND]);
            self::fail('A provider throttle should be visible.');
        } catch (LookupException $exception) {
            self::assertStringContainsString('trop de demandes', $exception->getMessage());
        }

        self::assertSame([self::ISBN_FOUND => null], $client->lookup([self::ISBN_FOUND]));
        self::assertSame(2, $transport->getRequestsCount());
    }

    public function testHandlesNetworkFailure(): void
    {
        $transport = new MockHttpClient(static function (): never {
            throw new TransportException('connection timed out');
        });

        $this->expectException(LookupException::class);
        $this->expectExceptionMessage('Impossible de lire');
        $this->client($transport)->lookup([self::ISBN_FOUND]);
    }

    public function testIncompleteRecordAndUntrustedCoverRemainEditable(): void
    {
        $response = json_encode([
            'ISBN:'.self::ISBN_FOUND => [
                'authors' => [null, ['name' => 23]],
                'publish_date' => 'unknown',
                'cover' => ['medium' => 'https://outside.test/image.jpg'],
            ],
        ], JSON_THROW_ON_ERROR);

        $book = $this->client(new MockHttpClient(new MockResponse($response)))->lookup([self::ISBN_FOUND])[self::ISBN_FOUND];

        self::assertNotNull($book);
        self::assertNull($book->title);
        self::assertNull($book->publisher);
        self::assertNull($book->publicationYear);
        self::assertNull($book->coverUrl);
        self::assertSame([], $book->authors);
    }

    private function client(MockHttpClient $transport, int $limit = 3): OpenLibraryClient
    {
        $throttle = new RateLimiterFactory(
            ['id' => 'open_library_test', 'policy' => 'fixed_window', 'limit' => $limit, 'interval' => '1 minute'],
            new InMemoryStorage(),
        );

        return new OpenLibraryClient($transport, new ArrayAdapter(), $throttle, self::USER_AGENT);
    }
}
