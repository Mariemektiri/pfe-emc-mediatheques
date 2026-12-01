<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Contribution;
use App\Entity\Copy;
use App\Entity\Edition;
use App\Entity\Work;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class CatalogController extends AbstractController
{
    private const PAGE_SIZE = 18;

    private const TYPES = [
        Work::TYPE_BOOK => 'Livre',
        Work::TYPE_COMIC => 'Bande dessinée',
        Work::TYPE_DVD => 'DVD',
    ];

    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    #[Route('/catalogue', name: 'app_catalogue', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $search = mb_substr(trim($request->query->getString('q')), 0, 180);
        $type = $request->query->getString('type');
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('work')
            ->from(Work::class, 'work')
            ->orderBy('work.title', 'ASC')
            ->addOrderBy('work.id', 'ASC');

        if (isset(self::TYPES[$type])) {
            $queryBuilder->andWhere('work.type = :type')->setParameter('type', $type);
        } else {
            $type = '';
        }

        if ('' !== $search) {
            $contributors = $this->entityManager->createQueryBuilder()
                ->select('credit.id')
                ->from(Contribution::class, 'credit')
                ->join('credit.contributor', 'person')
                ->where("credit.work = work AND person.name LIKE :search ESCAPE '!'");
            $editions = $this->entityManager->createQueryBuilder()
                ->select('edition.id')
                ->from(Edition::class, 'edition')
                ->where("edition.work = work AND (edition.isbn LIKE :search ESCAPE '!' OR edition.publisher LIKE :search ESCAPE '!')");
            $queryBuilder
                ->andWhere($queryBuilder->expr()->orX(
                    "work.title LIKE :search ESCAPE '!'",
                    $queryBuilder->expr()->exists($contributors->getDQL()),
                    $queryBuilder->expr()->exists($editions->getDQL()),
                ))
                ->setParameter('search', '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%');
        }

        $query = $queryBuilder->getQuery();
        $works = new Paginator($query, fetchJoinCollection: false);
        $resultCount = count($works);
        $lastPage = max(1, (int) ceil($resultCount / self::PAGE_SIZE));
        $page = min($lastPage, max(1, $request->query->getInt('page', 1)));
        $works->getQuery()->setFirstResult(($page - 1) * self::PAGE_SIZE)->setMaxResults(self::PAGE_SIZE);

        return $this->render('portal/catalogue.html.twig', [
            'works' => $works,
            'resultCount' => $resultCount,
            'page' => $page,
            'lastPage' => $lastPage,
            'types' => self::TYPES,
            'search' => $search,
            'type' => $type,
        ]);
    }

    #[Route('/catalogue/{id}', name: 'app_catalogue_work', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function work(#[MapEntity(id: 'id')] Work $work): Response
    {
        $credits = $this->entityManager->createQueryBuilder()
            ->select('credit, person')
            ->from(Contribution::class, 'credit')
            ->join('credit.contributor', 'person')
            ->where('credit.work = :work')
            ->setParameter('work', $work)
            ->orderBy('credit.role', 'ASC')
            ->addOrderBy('person.name', 'ASC')
            ->getQuery()->getResult();

        $copies = $this->entityManager->createQueryBuilder()
            ->select('edition.id AS editionId', 'site.name AS siteName', 'COUNT(copy.id) AS copies')
            ->addSelect('SUM(CASE WHEN copy.status = :available THEN 1 ELSE 0 END) AS available')
            ->from(Copy::class, 'copy')
            ->join('copy.edition', 'edition')
            ->join('copy.site', 'site')
            ->where('edition.work = :work')
            ->setParameter('work', $work)
            ->setParameter('available', Copy::STATUS_AVAILABLE)
            ->groupBy('edition.id', 'site.id', 'site.name')
            ->orderBy('site.name', 'ASC')
            ->getQuery()->getArrayResult();

        $copiesByEdition = [];
        foreach ($copies as $row) {
            $copiesByEdition[$row['editionId']][] = $row;
        }

        return $this->render('portal/work.html.twig', [
            'work' => $work,
            'type' => self::TYPES[$work->getType()],
            'credits' => $credits,
            'editions' => $this->entityManager->getRepository(Edition::class)->findBy(
                ['work' => $work],
                ['publicationYear' => 'DESC', 'id' => 'DESC'],
            ),
            'copiesByEdition' => $copiesByEdition,
        ]);
    }
}
