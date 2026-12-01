<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Member;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AccountFixtures extends Fixture implements DependentFixtureInterface
{
    public const ADMIN_EMAIL = 'admin@mediatheques.example';
    public const LIBRARIAN_EMAIL = 'bibliothecaire@mediatheques.example';
    public const MEMBER_EMAIL = 'lecteur-01@mediatheques.example';

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire(env: 'default::DEMO_ACCOUNT_PASSWORD')]
        private readonly ?string $demoPassword,
    ) {
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $generatePassword = null === $this->demoPassword || '' === $this->demoPassword;
        $password = $generatePassword ? bin2hex(random_bytes(12)) : $this->demoPassword;
        $member = $manager->getRepository(Member::class)->findOneBy(['email' => self::MEMBER_EMAIL]);
        if (!$member instanceof Member) {
            throw new \LogicException('La fiche adhérent de démonstration doit être chargée en premier.');
        }

        foreach ([
            self::ADMIN_EMAIL => User::ROLE_ADMIN,
            self::LIBRARIAN_EMAIL => User::ROLE_LIBRARIAN,
            self::MEMBER_EMAIL => User::ROLE_MEMBER,
        ] as $email => $role) {
            $account = (new User())->setEmail($email)->setRole($role);
            $account->setPassword($this->passwordHasher->hashPassword($account, $password));
            if (User::ROLE_MEMBER === $role) {
                $account->setMember($member);
            }
            $manager->persist($account);
        }

        $manager->flush();
        if ($generatePassword && \defined('STDOUT')) {
            fwrite(\STDOUT, sprintf("\nMot de passe des comptes de démonstration : %s\n", $password));
        }
    }
}
