<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Loan;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(User::ROLE_MEMBER)]
final class MemberAreaController extends AbstractController
{
    #[Route('/espace-adherent', name: 'app_member_area', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, EntityManagerInterface $entityManager): Response
    {
        $member = $user->getMember();
        if (null === $member) {
            throw $this->createAccessDeniedException('Aucune fiche adhérent liée à ce compte.');
        }

        $loans = $entityManager->createQueryBuilder()
            ->select('loan, copy, edition, work')
            ->from(Loan::class, 'loan')
            ->join('loan.copy', 'copy')
            ->join('copy.edition', 'edition')
            ->join('edition.work', 'work')
            ->where('loan.member = :member')
            ->setParameter('member', $member)
            ->orderBy('loan.borrowedAt', 'DESC')
            ->addOrderBy('loan.id', 'DESC')
            ->getQuery()->getResult();

        $reservations = $entityManager->createQueryBuilder()
            ->select('reservation, work, site')
            ->from(Reservation::class, 'reservation')
            ->join('reservation.work', 'work')
            ->join('reservation.pickupSite', 'site')
            ->where('reservation.member = :member')
            ->setParameter('member', $member)
            ->orderBy('reservation.requestedAt', 'DESC')
            ->addOrderBy('reservation.id', 'DESC')
            ->getQuery()->getResult();

        $response = $this->render('portal/member.html.twig', [
            'member' => $member,
            'currentLoans' => array_filter($loans, static fn (Loan $loan): bool => null === $loan->getReturnedAt()),
            'loanHistory' => array_filter($loans, static fn (Loan $loan): bool => null !== $loan->getReturnedAt()),
            'reservations' => $reservations,
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
