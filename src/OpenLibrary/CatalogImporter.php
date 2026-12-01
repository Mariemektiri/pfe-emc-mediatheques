<?php

declare(strict_types=1);

namespace App\OpenLibrary;

use App\Entity\Contribution;
use App\Entity\Contributor;
use App\Entity\Edition;
use App\Entity\Work;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

final class CatalogImporter
{
    public function __construct(private readonly ManagerRegistry $doctrine)
    {
    }

    /**
     * @param list<int|string> $isbnList
     *
     * @return array<int|string, array{id: int, isbn: string, title: string, publisher: string}>
     */
    public function existingEditions(array $isbnList): array
    {
        if ($isbnList === []) {
            return [];
        }

        $requested = array_fill_keys($isbnList, true);
        $existing = [];
        $rows = $this->manager()->createQuery(
            'SELECT e.id, e.isbn, e.publisher, w.title FROM App\Entity\Edition e JOIN e.work w WHERE e.isbn IS NOT NULL ORDER BY e.id',
        )->toIterable();

        foreach ($rows as $row) {
            $isbn = Isbn::normalize($row['isbn']);
            if ($isbn !== null && isset($requested[$isbn])) {
                $existing[$isbn] ??= $row;
            }
            if (count($existing) === count($requested)) {
                break;
            }
        }

        return $existing;
    }

    /**
     * @return list<Work>
     */
    public function matchingWorks(?string $title): array
    {
        if ($title === null || mb_strlen($title) > 255) {
            return [];
        }

        return $this->manager()->getRepository(Work::class)->findBy(
            ['title' => $title, 'type' => Work::TYPE_BOOK],
            ['id' => 'ASC'],
            10,
        );
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function createEdition(BookMetadata $book, array $fields): void
    {
        if (isset($this->existingEditions([$book->isbn])[$book->isbn])) {
            throw new \InvalidArgumentException('Cet ISBN figure déjà au catalogue.');
        }

        $workChoice = $this->field($fields, 'work', 'œuvre', 20);
        $publisher = $this->field($fields, 'publisher', 'éditeur', 150);
        $language = $this->field($fields, 'language', 'langue', 35);
        $year = $this->field($fields, 'year', 'année', 4);
        if (preg_match('/^(1[0-9]{3}|20[0-9]{2}|2100)$/D', $year) !== 1) {
            throw new \InvalidArgumentException('L’année doit être comprise entre 1000 et 2100.');
        }

        $entityManager = $this->manager();
        $work = $workChoice === 'new' ? null : $this->chooseWork($book, $workChoice);
        if ($work === null) {
            $title = $this->field($fields, 'title', 'titre', 255);
            $authors = $this->authors($fields['authors'] ?? '');
            $work = (new Work())->setTitle($title)->setType(Work::TYPE_BOOK);
            $entityManager->persist($work);

            foreach ($authors as $name) {
                $contributor = (new Contributor())->setName($name);
                $entityManager->persist($contributor);
                $entityManager->persist((new Contribution())
                    ->setContributor($contributor)
                    ->setWork($work)
                    ->setRole(Contribution::ROLE_AUTHOR));
            }
        }

        $edition = (new Edition())
            ->setWork($work)
            ->setIsbn($book->isbn)
            ->setPublisher($publisher)
            ->setPublicationYear((int) $year)
            ->setLanguage($language)
            ->setCoverUrl($book->coverUrl);
        $entityManager->persist($edition);

        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            $this->doctrine->resetManager();
            throw new \InvalidArgumentException('Cet ISBN vient d’être ajouté au catalogue.', 0, $exception);
        }
    }

    private function chooseWork(BookMetadata $book, string $id): Work
    {
        foreach ($this->matchingWorks($book->title) as $work) {
            if ((string) $work->getId() === $id) {
                return $work;
            }
        }

        throw new \InvalidArgumentException('Choisissez une œuvre proposée ou créez une nouvelle œuvre.');
    }

    /**
     * @return list<string>
     */
    private function authors(mixed $value): array
    {
        if (!is_string($value) || mb_strlen($value) > 4530) {
            throw new \InvalidArgumentException('Saisissez au plus trente noms d’auteur de 150 caractères chacun.');
        }

        $authors = array_values(array_unique(array_filter(
            array_map('trim', preg_split('/\R/u', $value) ?: []),
            static fn (string $name): bool => $name !== '',
        )));
        if (count($authors) > 30) {
            throw new \InvalidArgumentException('Saisissez au plus trente noms d’auteur.');
        }
        foreach ($authors as $author) {
            if (mb_strlen($author) > 150) {
                throw new \InvalidArgumentException('Un nom d’auteur ne peut pas dépasser 150 caractères.');
            }
        }

        return $authors;
    }

    /**
     * @param array<string, mixed> $fields
     */
    private function field(array $fields, string $name, string $label, int $maximum): string
    {
        $value = is_string($fields[$name] ?? null) ? trim($fields[$name]) : '';
        if ($value === '' || mb_strlen($value) > $maximum) {
            throw new \InvalidArgumentException(sprintf('Renseignez le champ « %s » (maximum %d caractères).', $label, $maximum));
        }

        return $value;
    }

    private function manager(): EntityManagerInterface
    {
        $manager = $this->doctrine->getManagerForClass(Edition::class);
        if (!$manager instanceof EntityManagerInterface) {
            throw new \LogicException('Le catalogue requiert un gestionnaire Doctrine ORM.');
        }

        return $manager;
    }
}
