<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\User;
use App\Entity\Work;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
final class DashboardController extends AbstractDashboardController
{
    private const UNBORROWED_PAGE_SIZE = 10;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RequestStack $requests,
    ) {
    }

    public function index(): Response
    {
        $copyCount = $this->entityManager->getRepository(Copy::class)->count([]);
        $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Casablanca'));
        $periodStart = $now->modify('-1 year');
        $loansInPeriod = $this->entityManager->createQueryBuilder()
            ->from(Loan::class, 'loan')
            ->where('loan.borrowedAt >= :periodStart AND loan.borrowedAt <= :now')
            ->setParameter('periodStart', $periodStart)
            ->setParameter('now', $now);
        $periodLoanCount = (int) (clone $loansInPeriod)->select('COUNT(loan.id)')->getQuery()->getSingleScalarResult();

        $mostBorrowed = $loansInPeriod
            ->select('work.id AS id', 'work.title AS title', 'COUNT(loan.id) AS loans')
            ->join('loan.copy', 'copy')
            ->join('copy.edition', 'edition')
            ->join('edition.work', 'work')
            ->groupBy('work.id', 'work.title')
            ->orderBy('loans', 'DESC')
            ->addOrderBy('work.title', 'ASC')
            ->addOrderBy('work.id', 'ASC')
            ->setMaxResults(10)
            ->getQuery()->getArrayResult();

        $borrowedWorks = $this->entityManager->createQueryBuilder()
            ->select('pastLoan.id')
            ->from(Loan::class, 'pastLoan')
            ->join('pastLoan.copy', 'pastCopy')
            ->join('pastCopy.edition', 'pastEdition')
            ->where('pastEdition.work = work');
        $unborrowed = $this->entityManager->createQueryBuilder()
            ->from(Work::class, 'work')
            ->where('NOT EXISTS ('.$borrowedWorks->getDQL().')');
        $unborrowedCount = (int) (clone $unborrowed)->select('COUNT(work.id)')->getQuery()->getSingleScalarResult();
        $unborrowedLastPage = max(1, (int) ceil($unborrowedCount / self::UNBORROWED_PAGE_SIZE));
        $requestedPage = $this->requests->getCurrentRequest()?->query->getInt('fonds', 1) ?? 1;
        $unborrowedPage = min($unborrowedLastPage, max(1, $requestedPage));

        $neverBorrowed = $unborrowed
            ->select('work.id AS id', 'work.title AS title')
            ->orderBy('work.title', 'ASC')
            ->addOrderBy('work.id', 'ASC')
            ->setFirstResult(($unborrowedPage - 1) * self::UNBORROWED_PAGE_SIZE)
            ->setMaxResults(self::UNBORROWED_PAGE_SIZE)
            ->getQuery()->getArrayResult();

        return $this->render('admin/dashboard.html.twig', [
            'workCount' => $this->entityManager->getRepository(Work::class)->count([]),
            'copyCount' => $copyCount,
            'memberCount' => $this->entityManager->getRepository(Member::class)->count([]),
            'openLoanCount' => $this->entityManager->getRepository(Loan::class)->count(['returnedAt' => null]),
            'periodStart' => $periodStart,
            'periodEnd' => $now,
            'periodLoanCount' => $periodLoanCount,
            'turnover' => $copyCount > 0 ? $periodLoanCount / $copyCount : 0,
            'mostBorrowed' => $mostBorrowed,
            'neverBorrowed' => $neverBorrowed,
            'unborrowedCount' => $unborrowedCount,
            'unborrowedPage' => $unborrowedPage,
            'unborrowedLastPage' => $unborrowedLastPage,
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Réseau des médiathèques');
    }

    public function configureAssets(): Assets
    {
        return parent::configureAssets()->addCssFile('styles/admin.css');
    }

    public function configureCrud(): Crud
    {
        return parent::configureCrud()
            ->setDateFormat('dd/MM/yyyy')
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setPaginatorPageSize(25);
    }

    public function configureActions(): Actions
    {
        return parent::configureActions()->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Accueil', 'fa fa-house');
        yield MenuItem::linkToRoute('Catalogue public', 'fa fa-globe', 'app_catalogue');

        yield MenuItem::section('Catalogue');
        yield MenuItem::linkToRoute('Import par ISBN', 'fa fa-cloud-arrow-down', 'admin_open_library');
        yield MenuItem::linkTo(WorkCrudController::class, 'Œuvres', 'fa fa-book');
        yield MenuItem::linkTo(EditionCrudController::class, 'Éditions', 'fa fa-layer-group');
        yield MenuItem::linkTo(CopyCrudController::class, 'Exemplaires', 'fa fa-barcode');
        yield MenuItem::linkTo(ContributorCrudController::class, 'Contributeurs', 'fa fa-pen-nib');
        yield MenuItem::linkTo(ContributionCrudController::class, 'Contributions', 'fa fa-feather');

        yield MenuItem::section('Adhésions');
        yield MenuItem::linkTo(MemberCrudController::class, 'Adhérents', 'fa fa-users');
        yield MenuItem::linkTo(SubscriptionPlanCrudController::class, 'Formules', 'fa fa-id-card');
        yield MenuItem::linkTo(UserCrudController::class, 'Comptes', 'fa fa-user-shield')->setPermission(User::ROLE_ADMIN);

        yield MenuItem::section('Circulation');
        yield MenuItem::linkToRoute('Opérations', 'fa fa-clipboard-list', 'admin_circulation');
        yield MenuItem::linkTo(LoanCrudController::class, 'Prêts', 'fa fa-right-left');
        yield MenuItem::linkTo(ReservationCrudController::class, 'Réservations', 'fa fa-calendar');
        yield MenuItem::linkTo(PenaltyCrudController::class, 'Pénalités', 'fa fa-receipt');
        yield MenuItem::linkTo(TransferCrudController::class, 'Transferts', 'fa fa-truck');
        yield MenuItem::linkTo(SiteCrudController::class, 'Sites', 'fa fa-building');
    }
}
