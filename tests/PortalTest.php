<?php

declare(strict_types=1);

namespace App\Tests;

use App\DataFixtures\AccountFixtures;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Reservation;
use App\Entity\User;
use App\Entity\Work;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class PortalTest extends WebTestCase
{
    public function testPublicCatalogueCanBeSearchedAndShowAvailability(): void
    {
        $client = self::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Catalogue des médiathèques');
        self::assertSelectorCount(18, '.catalogue-grid article');
        self::assertSelectorExists('nav a[rel="next"]');

        $crawler = $client->request('GET', '/catalogue', ['q' => 'carnets de route', 'type' => 'book']);

        self::assertResponseIsSuccessful();
        self::assertSelectorCount(15, '.catalogue-grid article');
        self::assertSelectorTextContains('.catalogue-grid', 'Les carnets de route');
        self::assertSelectorNotExists('nav a[rel="next"]');

        $client->click($crawler->filter('.catalogue-grid h3 a')->first()->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Les carnets de route');
        self::assertSelectorTextContains('#editions', 'Éditions et disponibilités');
        self::assertSelectorExists('.edition-copy');

        $client->request('GET', '/catalogue', ['q' => 'carnets de route', 'type' => 'dvd']);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Aucune œuvre ne correspond');
    }

    public function testCatalogueCanFindContributorsAndIsbn(): void
    {
        $client = self::createClient();
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $work = $manager->getRepository(Work::class)->findOneBy(['type' => Work::TYPE_BOOK], ['id' => 'ASC']);
        self::assertInstanceOf(Work::class, $work);
        $isbn = '9780000000002';
        $edition = (new Edition())
            ->setWork($work)
            ->setPublisher('Éditeur de test')
            ->setPublicationYear(2026)
            ->setLanguage('fr')
            ->setIsbn($isbn);
        $manager->persist($edition);
        $manager->flush();
        $editionId = $edition->getId();

        try {
            $client->request('GET', '/catalogue', ['q' => $isbn]);
            self::assertResponseIsSuccessful();
            self::assertSelectorCount(1, '.catalogue-grid article');
            self::assertSelectorTextContains('.catalogue-grid', $work->getTitle());

            $client->request('GET', '/catalogue', ['q' => 'Ilyas Ameziane']);
            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.catalogue-grid article');
        } finally {
            $manager = self::getContainer()->get(EntityManagerInterface::class);
            $manager->remove($manager->find(Edition::class, $editionId));
            $manager->flush();
        }
    }

    public function testMemberAreaOnlyShowsTheAuthenticatedMembersRecords(): void
    {
        $client = self::createClient();
        $memberAccount = self::account(AccountFixtures::MEMBER_EMAIL);
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $otherMember = $manager->getRepository(Member::class)->findOneBy(['email' => 'lecteur-02@mediatheques.example']);
        self::assertInstanceOf(Member::class, $otherMember);
        $ownLoan = $manager->getRepository(Loan::class)->findOneBy(['member' => $memberAccount->getMember(), 'returnedAt' => null]);
        $otherLoan = $manager->getRepository(Loan::class)->findOneBy(['member' => $otherMember, 'returnedAt' => null]);
        self::assertInstanceOf(Loan::class, $ownLoan);
        self::assertInstanceOf(Loan::class, $otherLoan);
        $ownTitle = $ownLoan->getCopy()->getEdition()->getWork()->getTitle();
        $otherTitle = $otherLoan->getCopy()->getEdition()->getWork()->getTitle();

        $reservation = (new Reservation())
            ->setMember($memberAccount->getMember())
            ->setWork($otherLoan->getCopy()->getEdition()->getWork())
            ->setPickupSite($memberAccount->getMember()->getHomeSite())
            ->setRequestedAt(new DateTimeImmutable());
        $manager->persist($reservation);
        $manager->flush();
        $reservationId = $reservation->getId();

        try {
            $client->loginUser($memberAccount);
            $client->request('GET', '/espace-adherent', ['member' => $otherMember->getId()]);

            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('h1', 'Espace adhérent');
            self::assertSelectorTextContains('#prets', $ownTitle);
            self::assertSelectorTextNotContains('#prets', $otherTitle);
            self::assertSelectorExists('#historique tbody tr');
            self::assertSelectorTextContains('#reservations tbody', $otherTitle);

            $client->request('GET', '/admin');
            self::assertResponseStatusCodeSame(403);
        } finally {
            $manager = self::getContainer()->get(EntityManagerInterface::class);
            $reservation = $manager->find(Reservation::class, $reservationId);
            $manager->remove($reservation);
            $manager->flush();
        }
    }

    public function testStaffCanAccessBackOfficeAndOnlyAdminCanManageAccounts(): void
    {
        $client = self::createClient();
        foreach (['/espace-adherent', '/admin'] as $url) {
            $client->request('GET', $url);
            self::assertResponseRedirects(null, 302);
            self::assertSame('/connexion', parse_url($client->getResponse()->headers->get('Location'), PHP_URL_PATH));
        }

        $client->loginUser(self::account(AccountFixtures::LIBRARIAN_EMAIL));
        $client->request('GET', '/admin/user');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/espace-adherent');
        self::assertResponseStatusCodeSame(403);

        $client->loginUser(self::account(AccountFixtures::ADMIN_EMAIL));
        $client->request('GET', '/admin/user');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Comptes');

        $client->request('GET', '/admin/user/new');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[type="password"][name="User[plainPassword]"]');
    }

    public function testLoginAndLogoutUseAStoredPasswordHash(): void
    {
        $client = self::createClient();
        $email = 'test-login-'.bin2hex(random_bytes(5)).'@mediatheques.example';
        $password = bin2hex(random_bytes(12));
        $user = (new User())->setEmail($email)->setRole(User::ROLE_LIBRARIAN);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, $password));
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        $manager->persist($user);
        $manager->flush();

        try {
            $client->request('GET', '/connexion');
            $client->submitForm('Se connecter', ['_username' => $email, '_password' => $password]);
            self::assertResponseRedirects();
            $client->followRedirect();
            self::assertResponseRedirects('/admin');
            $client->followRedirect();
            self::assertResponseIsSuccessful();

            $client->request('GET', '/catalogue');
            $client->submitForm('Déconnexion');
            self::assertResponseRedirects();
            $client->request('GET', '/admin');
            self::assertSame('/connexion', parse_url($client->getResponse()->headers->get('Location'), PHP_URL_PATH));
        } finally {
            $manager = self::getContainer()->get(EntityManagerInterface::class);
            $account = $manager->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($account instanceof User) {
                $manager->remove($account);
                $manager->flush();
            }
        }
    }

    public function testAdminCreatesAnAccountWithAHashedPassword(): void
    {
        $client = self::createClient();
        $client->loginUser(self::account(AccountFixtures::ADMIN_EMAIL));
        $email = 'test-account-'.bin2hex(random_bytes(5)).'@mediatheques.example';
        $password = bin2hex(random_bytes(12));

        try {
            $crawler = $client->request('GET', '/admin/user/new');
            $client->submit($crawler->filter('form.ea-new-form')->form([
                'User[email]' => $email,
                'User[role]' => User::ROLE_LIBRARIAN,
                'User[plainPassword]' => $password,
            ]));

            self::assertResponseRedirects();
            $user = self::account($email);
            self::assertSame([User::ROLE_LIBRARIAN], $user->getRoles());
            self::assertNotSame($password, $user->getPassword());
            self::assertTrue(self::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, $password));

            $crawler = $client->request('GET', '/admin/user/'.$user->getId().'/edit');
            $client->submit($crawler->filter('form.ea-edit-form')->form());
            self::assertResponseRedirects();
            self::assertSame($user->getPassword(), self::account($email)->getPassword());
        } finally {
            $manager = self::getContainer()->get(EntityManagerInterface::class);
            $account = $manager->getRepository(User::class)->findOneBy(['email' => $email]);
            if ($account instanceof User) {
                $manager->remove($account);
                $manager->flush();
            }
        }
    }

    private static function account(string $email): User
    {
        $user = self::getContainer()->get(EntityManagerInterface::class)->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertInstanceOf(User::class, $user);

        return $user;
    }
}
