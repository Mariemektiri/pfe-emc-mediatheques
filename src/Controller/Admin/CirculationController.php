<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Circulation\CirculationService;
use App\Entity\Copy;
use App\Entity\Loan;
use App\Entity\Member;
use App\Entity\Penalty;
use App\Entity\Reservation;
use App\Entity\Site;
use App\Entity\Transfer;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CirculationController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em, private readonly CirculationService $circulation)
    {
    }

    #[Route('/admin/circulation', name: 'admin_circulation', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('circulation', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }

            try {
                $this->execute($request);
                $this->addFlash('circulation_success', 'Opération enregistrée.');
            } catch (\DomainException $error) {
                $this->addFlash('circulation_error', $error->getMessage());
            }

            return $this->redirectToRoute('admin_circulation', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/circulation.html.twig', [
            'sites' => $this->em->getRepository(Site::class)->findBy([], ['name' => 'ASC']),
            'works' => $this->em->getRepository(Work::class)->findBy([], ['title' => 'ASC']),
            'loans' => $this->em->getRepository(Loan::class)->findBy(['returnedAt' => null], ['dueAt' => 'ASC']),
            'reservations' => $this->em->getRepository(Reservation::class)->findBy([
                'status' => [Reservation::STATUS_WAITING, Reservation::STATUS_IN_TRANSFER, Reservation::STATUS_HELD],
            ], ['requestedAt' => 'ASC']),
            'transfers' => $this->em->getRepository(Transfer::class)->findBy(['receivedAt' => null], ['requestedAt' => 'ASC']),
            'penalties' => $this->em->getRepository(Penalty::class)->findBy(['settledAt' => null], ['createdAt' => 'ASC']),
            'selectedId' => $request->query->getInt('record'),
            'selectedType' => $request->query->getString('type'),
        ]);
    }

    private function execute(Request $request): void
    {
        $conditions = [Copy::STATUS_AVAILABLE, Copy::STATUS_DAMAGED, Copy::STATUS_LOST];
        $condition = $request->request->getString('condition', Copy::STATUS_AVAILABLE);
        if (!in_array($condition, $conditions, true)) {
            throw new \DomainException('Choisissez un état valide.');
        }

        match ($request->request->getString('operation')) {
            'checkout' => $this->circulation->checkOut($this->copy($request), $this->member($request)),
            'reserve' => $this->circulation->reserve(
                $this->record(Work::class, $request->request->getInt('work')),
                $this->member($request),
                $this->record(Site::class, $request->request->getInt('site')),
            ),
            'renew' => $this->circulation->renew($this->record(Loan::class, $request->request->getInt('record'))),
            'return' => $this->circulation->closeLoan($this->record(Loan::class, $request->request->getInt('record')), $condition),
            'cancel' => $this->circulation->cancel($this->record(Reservation::class, $request->request->getInt('record'))),
            'send' => $this->circulation->transfer($this->copy($request), $this->record(Site::class, $request->request->getInt('site'))),
            'receive' => $this->circulation->receive($this->record(Transfer::class, $request->request->getInt('record'))),
            'condition' => $this->circulation->changeCondition($this->copy($request), $condition),
            'settle' => $this->circulation->settle($this->record(Penalty::class, $request->request->getInt('record'))),
            default => throw new \DomainException('Choisissez une opération de circulation.'),
        };
    }

    private function copy(Request $request): Copy
    {
        return $this->em->getRepository(Copy::class)->findOneBy(['barcode' => trim($request->request->getString('barcode'))])
            ?? throw new \DomainException('Le code-barres ne correspond à aucun exemplaire.');
    }

    private function member(Request $request): Member
    {
        return $this->em->getRepository(Member::class)->findOneBy(['email' => trim($request->request->getString('email'))])
            ?? throw new \DomainException('L’adresse ne correspond à aucun adhérent.');
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    private function record(string $class, int $id): object
    {
        return $this->em->find($class, $id) ?? throw new \DomainException('Sélectionnez un élément de la liste.');
    }
}
