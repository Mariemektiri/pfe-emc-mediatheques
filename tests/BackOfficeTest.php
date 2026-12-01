<?php

declare(strict_types=1);

namespace App\Tests;

use App\DataFixtures\AccountFixtures;
use App\Entity\Site;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BackOfficeTest extends WebTestCase
{
    public function testLibrarianCanOpenDashboard(): void
    {
        $client = self::createClient();
        self::signInLibrarian($client);
        $client->request('GET', '/admin');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Accueil');
        self::assertSelectorExists('#main a[href="/admin/work"]');
        self::assertSelectorExists('#main a[href="/admin/copy"]');
        self::assertSelectorExists('#main a[href="/admin/member"]');
        self::assertSelectorExists('#main a[href^="/admin/loan?"]');
        self::assertSelectorExists('#turnover-rate');
        self::assertSelectorExists('#most-borrowed tbody tr');
        self::assertSelectorExists('#never-borrowed li');
        self::assertSelectorExists('#jamais-empruntees a[rel="next"]');
    }

    #[DataProvider('resources')]
    public function testResourceIndexAndCreationForm(string $slug, string $pluralLabel, bool $editable = true): void
    {
        $client = self::createClient();
        self::signInLibrarian($client);
        $client->request('GET', '/admin/'.$slug);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', $pluralLabel);

        if (!$editable) {
            self::assertSelectorNotExists(sprintf('a[href="/admin/%s/new"]', $slug));

            return;
        }

        $client->request('GET', '/admin/'.$slug.'/new');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form.ea-new-form');
    }

    public static function resources(): iterable
    {
        yield 'œuvres' => ['work', 'Œuvres'];
        yield 'éditions' => ['edition', 'Éditions'];
        yield 'exemplaires' => ['copy', 'Exemplaires'];
        yield 'contributeurs' => ['contributor', 'Contributeurs'];
        yield 'contributions' => ['contribution', 'Contributions'];
        yield 'adhérents' => ['member', 'Adhérents'];
        yield 'formules' => ['subscription-plan', 'Formules d’abonnement'];
        yield 'prêts' => ['loan', 'Prêts', false];
        yield 'réservations' => ['reservation', 'Réservations', false];
        yield 'pénalités' => ['penalty', 'Pénalités', false];
        yield 'transferts' => ['transfer', 'Transferts', false];
        yield 'sites' => ['site', 'Sites'];
    }

    public function testSiteCanBeCreatedEditedAndDeleted(): void
    {
        $client = self::createClient();
        self::signInLibrarian($client);
        $name = 'Site de test '.bin2hex(random_bytes(5));
        $address = '12 rue des Orangers, Agadir';
        $updatedAddress = '18 rue des Orangers, Agadir';

        $crawler = $client->request('GET', '/admin/site/new');
        $client->submit($crawler->filter('form.ea-new-form')->form([
            'Site[name]' => $name,
            'Site[address]' => $address,
        ]));

        self::assertResponseRedirects();
        $site = self::findSite($name);
        self::assertNotNull($site);
        self::assertSame($address, $site->getAddress());
        $siteUrl = '/admin/site/'.$site->getId();

        $crawler = $client->request('GET', $siteUrl.'/edit');
        $client->submit($crawler->filter('form.ea-edit-form')->form([
            'Site[address]' => $updatedAddress,
        ]));

        self::assertResponseRedirects();
        self::assertSame($updatedAddress, self::findSite($name)?->getAddress());

        $crawler = $client->request('GET', $siteUrl);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#main', $updatedAddress);

        $csrfToken = $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value');
        $client->request('POST', $siteUrl.'/delete', ['token' => $csrfToken]);

        self::assertResponseRedirects();
        self::assertNull(self::findSite($name));
    }

    private static function signInLibrarian(KernelBrowser $client): void
    {
        $user = self::getContainer()
            ->get(EntityManagerInterface::class)
            ->getRepository(User::class)
            ->findOneBy(['email' => AccountFixtures::LIBRARIAN_EMAIL]);
        self::assertInstanceOf(User::class, $user);
        $client->loginUser($user);
    }

    private static function findSite(string $name): ?Site
    {
        return self::getContainer()
            ->get(EntityManagerInterface::class)
            ->getRepository(Site::class)
            ->findOneBy(['name' => $name]);
    }
}
