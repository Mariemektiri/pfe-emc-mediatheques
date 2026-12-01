<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Contribution;
use App\Entity\Contributor;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\SubscriptionPlan;
use App\Entity\Transfer;
use App\Entity\Work;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class AppFixtures extends Fixture
{
    private const PLACES = [
        'la baie d’Agadir', 'la vallée du Drâa', 'l’Anti-Atlas', 'la médina de Tiznit',
        'la côte d’Imsouane', 'Taroudant', 'l’oasis de Fint', 'Tafraout',
        'la vallée du Paradis', 'l’embouchure du Souss', 'la palmeraie de Skoura',
        'la lagune de Khnifiss', 'la vieille ville d’Essaouira', 'le Haut Atlas', 'les dunes de Merzouga',
    ];

    private const COLLECTIONS = [
        Work::TYPE_BOOK => [
            ['Les carnets de route — %s', 'Éditions Alizés'],
            ['Contes du soir — %s', 'Maison du Grenadier'],
            ['Paysages et sentiers — %s', 'Cartes du Sud'],
            ['Histoires de marchés — %s', 'Éditions de l’Arganier'],
            ['L’eau et les saisons — %s', 'Terre et Pages'],
            ['D’un village à l’autre — %s', 'Maison du Grenadier'],
            ['Le goût des récoltes — %s', 'Éditions de l’Arganier'],
            ['Métiers et savoir-faire — %s', 'Atelier du Livre'],
            ['Mémoires d’enfance — %s', 'Éditions Alizés'],
            ['À l’écoute des oiseaux — %s', 'Terre et Pages'],
        ],
        Work::TYPE_COMIC => [
            ['Les balades de Lina — %s', 'Cases du Sud'],
            ['Un été avec Samir — %s', 'Encre et Sable'],
            ['Yasmine mène l’enquête — %s', 'Cases du Sud'],
            ['Le chat du quartier — %s', 'Bulles du Rivage'],
        ],
        Work::TYPE_DVD => [
            ['Regards documentaires — %s', 'Horizons Images'],
            ['Petits paysages, grandes histoires — %s', 'Studio du Rivage'],
            ['Paroles d’artisans — %s', 'Horizons Images'],
        ],
    ];

    public function load(ObjectManager $manager): void
    {
        $reference = new DateTimeImmutable('2026-12-01 12:00', new DateTimeZone('Africa/Casablanca'));
        $talborjt = (new Site())->setName('Médiathèque de Talborjt')->setAddress('Rue de l’Arganier, Talborjt, Agadir');
        $hayMohammadi = (new Site())->setName('Médiathèque de Hay Mohammadi')->setAddress('Avenue des Jardins, Hay Mohammadi, Agadir');
        $manager->persist($talborjt);
        $manager->persist($hayMohammadi);

        $copiesByWork = $this->loadCatalog($manager, [$talborjt, $hayMohammadi]);
        $members = $this->loadMembers($manager, [$talborjt, $hayMohammadi], $reference);
        $this->loadCirculation($manager, $copiesByWork, $members, $reference);

        $inTransit = $copiesByWork[210][0];
        $source = $inTransit->getSite();
        $manager->persist((new Transfer())
            ->setCopy($inTransit->setStatus(Copy::STATUS_IN_TRANSFER))
            ->setSourceSite($source)
            ->setDestinationSite($source === $talborjt ? $hayMohammadi : $talborjt)
            ->setRequestedAt($reference->modify('-1 day')));

        $delivered = $copiesByWork[214][0];
        $source = $delivered->getSite();
        $destination = $source === $talborjt ? $hayMohammadi : $talborjt;
        $manager->persist((new Transfer())
            ->setCopy($delivered->setSite($destination))
            ->setSourceSite($source)
            ->setDestinationSite($destination)
            ->setRequestedAt($reference->modify('-12 days'))
            ->setReceivedAt($reference->modify('-10 days')));

        $copiesByWork[232][0]->setStatus(Copy::STATUS_DAMAGED);
        $manager->flush();
    }

    /**
     * @param list<Site> $sites
     * @return list<list<Copy>>
     */
    private function loadCatalog(ObjectManager $manager, array $sites): array
    {
        $contributors = [];
        foreach ([
            'Ilyas Ameziane', 'Noura Aït Melloul', 'Salma Bouanani', 'Anas Belkadi',
            'Mina Ouarzazi', 'Meriem Lahlou', 'Rachid Izem', 'Rim El Fassi',
            'Ahmed Ouhmid', 'Yasmina Benkirane', 'Kenza Afilal', 'Soufiane Ouahbi',
        ] as $name) {
            $contributor = (new Contributor())->setName($name);
            $manager->persist($contributor);
            $contributors[] = $contributor;
        }

        $copiesByWork = [];
        $copyNumber = 0;
        foreach (self::PLACES as $place) {
            foreach (self::COLLECTIONS as $type => $titles) {
                foreach ($titles as [$title, $publisher]) {
                    $index = count($copiesByWork);
                    $site = $sites[$index % 2];
                    $otherSite = $sites[($index + 1) % 2];
                    $work = (new Work())->setTitle(sprintf($title, $place))->setType($type);
                    $manager->persist($work);
                    $this->addContribution($manager, $work, $contributors[$index % 8], Contribution::ROLE_AUTHOR);

                    if ($index % 11 === 0) {
                        $this->addContribution($manager, $work, $contributors[($index + 3) % 8], Contribution::ROLE_AUTHOR);
                    }
                    if ($type === Work::TYPE_COMIC) {
                        $this->addContribution($manager, $work, $contributors[8 + ($index % 2)], Contribution::ROLE_ILLUSTRATOR);
                    }
                    if ($type === Work::TYPE_BOOK && $index % 6 === 0) {
                        $this->addContribution($manager, $work, $contributors[10 + (intdiv($index, 6) % 2)], Contribution::ROLE_TRANSLATOR);
                    }

                    $year = 2002 + (($index * 7) % 23);
                    $edition = $this->addEdition($manager, $work, $publisher, $year);
                    $copies = [$this->addCopy($manager, $edition, $site, ++$copyNumber)];
                    if ($index % 3 === 0) {
                        $copies[] = $this->addCopy($manager, $edition, $otherSite, ++$copyNumber);
                    }
                    if ($index % 8 === 0 && $type !== Work::TYPE_DVD) {
                        $reissue = $this->addEdition($manager, $work, $publisher, $year + 2);
                        $copies[] = $this->addCopy($manager, $reissue, $otherSite, ++$copyNumber);
                    }
                    $copiesByWork[] = $copies;
                }
            }
        }

        return $copiesByWork;
    }

    private function addContribution(ObjectManager $manager, Work $work, Contributor $contributor, string $role): void
    {
        $manager->persist((new Contribution())->setWork($work)->setContributor($contributor)->setRole($role));
    }

    private function addEdition(ObjectManager $manager, Work $work, string $publisher, int $year): Edition
    {
        $edition = (new Edition())->setWork($work)->setPublisher($publisher)->setPublicationYear($year)->setLanguage('fr');
        $manager->persist($edition);

        return $edition;
    }

    private function addCopy(ObjectManager $manager, Edition $edition, Site $site, int $number): Copy
    {
        $copy = (new Copy())
            ->setEdition($edition)
            ->setSite($site)
            ->setBarcode(sprintf('EX-%05d', $number))
            ->setStatus(Copy::STATUS_AVAILABLE);
        $manager->persist($copy);

        return $copy;
    }

    /**
     * @param list<Site> $sites
     * @return list<Member>
     */
    private function loadMembers(ObjectManager $manager, array $sites, DateTimeImmutable $reference): array
    {
        $plans = [
            (new SubscriptionPlan())->setName('Découverte')->setMaxLoans(2)->setLoanDays(14),
            (new SubscriptionPlan())->setName('Classique')->setMaxLoans(4)->setLoanDays(21),
            (new SubscriptionPlan())->setName('Passion')->setMaxLoans(6)->setLoanDays(28),
        ];
        foreach ($plans as $plan) {
            $manager->persist($plan);
        }

        $firstNames = ['Aya', 'Younes', 'Amal', 'Hamza', 'Meryem', 'Ibtissam', 'Anouar', 'Siham', 'Ihsan', 'Khadija'];
        $lastNames = ['Aït Ali', 'Bensaïd', 'El Amrani', 'Bouhmidi', 'Idrissi', 'Oufkir'];
        $members = [];
        foreach ($firstNames as $index => $firstName) {
            for ($memberIndex = 0; $memberIndex < 3; ++$memberIndex) {
                $number = count($members);
                $member = (new Member())
                    ->setFirstName($firstName)
                    ->setLastName($lastNames[($index + $memberIndex * 2) % count($lastNames)])
                    ->setEmail(sprintf('lecteur-%02d@mediatheques.example', $number + 1))
                    ->setHomeSite($sites[$number % 2])
                    ->setSubscriptionPlan($plans[($index + $memberIndex) % count($plans)])
                    ->setJoinedAt($reference->modify(sprintf('-%d days', 90 + $number * 4)));
                $manager->persist($member);
                $members[] = $member;
            }
        }

        return $members;
    }

    /**
     * @param list<list<Copy>> $copiesByWork
     * @param list<Member> $members
     */
    private function loadCirculation(ObjectManager $manager, array $copiesByWork, array $members, DateTimeImmutable $reference): void
    {
        foreach ($members as $index => $member) {
            $loanDays = $member->getSubscriptionPlan()->getLoanDays();
            $renewalCount = $index % 5 === 0 ? 1 : 0;
            $currentLoanDays = $loanDays * ($renewalCount + 1);
            $loanAge = $index % 4 === 0 ? $currentLoanDays + 3 + ($index % 7) : 2 + ($index % 8);
            $currentStart = $reference->modify(sprintf('-%d days', $loanAge));
            $copy = $copiesByWork[$index * 4 + $index % 2][0];
            $manager->persist((new Loan())
                ->setCopy($copy->setStatus(Copy::STATUS_ON_LOAN))
                ->setMember($member)
                ->setBorrowedAt($currentStart)
                ->setDueAt($currentStart->modify(sprintf('+%d days', $currentLoanDays)))
                ->setRenewalCount($renewalCount));

            $previousStart = $reference->modify(sprintf('-%d days', 55 + $index));
            $due = $previousStart->modify(sprintf('+%d days', $loanDays));
            $daysLate = $index % 6 === 0 ? 3 + $index % 5 : 0;
            $actualReturn = $daysLate > 0 ? $due->modify(sprintf('+%d days', $daysLate)) : $due->modify('-2 days');
            $previousLoan = (new Loan())
                ->setCopy($copiesByWork[120 + $index][0])
                ->setMember($member)
                ->setBorrowedAt($previousStart)
                ->setDueAt($due)
                ->setReturnedAt($actualReturn)
                ->setRenewalCount(0);
            $manager->persist($previousLoan);

            if ($daysLate > 0) {
                $manager->persist((new Penalty())
                    ->setLoan($previousLoan)
                    ->setAmountCents(200 * $daysLate)
                    ->setReason('Retard de retour')
                    ->setCreatedAt($actualReturn)
                    ->setSettledAt($index % 12 === 0 ? $actualReturn->modify('+1 day') : null));
            }
        }

        $checkedOutCopy = $copiesByWork[5][0];
        $waitingWork = $checkedOutCopy->getEdition()->getWork();
        foreach ([$members[4], $members[11]] as $index => $member) {
            $manager->persist((new Reservation())
                ->setWork($waitingWork)
                ->setMember($member)
                ->setPickupSite($member->getHomeSite())
                ->setRequestedAt($reference->modify(sprintf('-%d days', 2 - $index)))
                ->setStatus(Reservation::STATUS_WAITING));
        }

        $heldCopy = $copiesByWork[192][0]->setStatus(Copy::STATUS_RESERVED);
        $manager->persist((new Reservation())
            ->setWork($heldCopy->getEdition()->getWork())
            ->setMember($members[7])
            ->setPickupSite($heldCopy->getSite())
            ->setAssignedCopy($heldCopy)
            ->setRequestedAt($reference->modify('-4 days'))
            ->setStatus(Reservation::STATUS_HELD)
            ->setHeldUntil($reference->modify('+1 day')));
    }
}
