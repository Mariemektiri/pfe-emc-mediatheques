<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Contribution;
use App\Entity\Edition;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class OpenLibraryImportTest extends WebTestCase
{
    private const ISBN = '9798000000007';
    private const MISSING_ISBN = '9780385472579';
    private const ROUTE = '/admin/import-isbn';

    public function testStaffCanReviewAndImportWithoutOverwritingAnExistingIsbn(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $container = self::getContainer();
        $cover = 'https://covers.openlibrary.org/b/id/4507601-M.jpg';
        $payload = json_encode([
            'ISBN:'.self::ISBN => [
                'title' => 'Ouvrage de test',
                'authors' => [['name' => 'Autrice de test']],
                'publishers' => [['name' => 'Éditeur proposé']],
                'publish_date' => '2021',
                'cover' => ['medium' => $cover],
            ],
        ], JSON_THROW_ON_ERROR);
        $requestCount = 0;
        $transport = new MockHttpClient(static function () use ($payload, &$requestCount): MockResponse {
            ++$requestCount;

            return new MockResponse($payload);
        });
        $container->set(HttpClientInterface::class, $transport);
        $cache = new FilesystemAdapter('isbn_test_'.bin2hex(random_bytes(6)), 0, sys_get_temp_dir());
        $container->set('cache.app', $cache);

        $manager = $container->get(EntityManagerInterface::class);
        $connection = $manager->getConnection();
        $connection->beginTransaction();
        try {
            $libraryStaff = (new User())
                ->setEmail('isbn-test-'.bin2hex(random_bytes(6)).'@example.test')
                ->setRole(User::ROLE_LIBRARIAN)
                ->setPassword('test');
            $manager->persist($libraryStaff);
            $manager->flush();
            $client->loginUser($libraryStaff);

            $crawler = $client->request('GET', self::ROUTE);
            self::assertResponseIsSuccessful();
            $lookup = [
                'action' => 'lookup',
                '_token' => $crawler->filter('#isbn-lookup input[name="_token"]')->attr('value'),
                'isbns' => self::ISBN."\n".self::MISSING_ISBN,
            ];
            $client->request('POST', self::ROUTE, $lookup);
            self::assertResponseRedirects(self::ROUTE, 303);
            $crawler = $client->followRedirect();
            self::assertSelectorTextContains('h2', 'Aperçu des fiches');
            self::assertSelectorTextContains('main', 'n’a renvoyé aucune édition');
            self::assertNull($manager->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN]));

            $client->request('POST', self::ROUTE, [
                'action' => 'import',
                '_token' => $crawler->filter('#isbn-import input[name="_token"]')->attr('value'),
                'draft' => $crawler->filter('input[name="draft"]')->attr('value'),
                'selected' => [self::ISBN],
                'edits' => [
                    self::ISBN => [
                        'work' => 'new',
                        'title' => 'Ouvrage de test',
                        'publisher' => 'Éditeur vérifié',
                        'authors' => 'Autrice de test',
                        'language' => 'fr',
                        'year' => '2021',
                    ],
                ],
            ]);
            self::assertResponseRedirects(self::ROUTE, 303);
            $client->followRedirect();
            self::assertSelectorTextContains('[role="status"]', '1 édition(s) ajoutée(s)');
            $edition = $manager->getRepository(Edition::class)->findOneBy(['isbn' => self::ISBN]);
            self::assertNotNull($edition);
            self::assertSame('Éditeur vérifié', $edition->getPublisher());
            self::assertSame($cover, $edition->getCoverUrl());
            $contribution = $manager->getRepository(Contribution::class)->findOneBy(['work' => $edition->getWork()]);
            self::assertSame('Autrice de test', $contribution?->getContributor()?->getName());

            $client->request('POST', self::ROUTE, $lookup);
            self::assertResponseRedirects(self::ROUTE, 303);
            $client->followRedirect();
            self::assertSelectorTextContains('main', 'Le catalogue contient déjà');
            self::assertSelectorNotExists('input[name="selected[]"]');
            self::assertSame('Éditeur vérifié', $edition->getPublisher());
            self::assertSame(1, $requestCount);
        } finally {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }
            $manager->clear();
            $cache->clear();
        }
    }
}
