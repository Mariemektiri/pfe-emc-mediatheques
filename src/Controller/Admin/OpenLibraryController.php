<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\OpenLibrary\CatalogImporter;
use App\OpenLibrary\Isbn;
use App\OpenLibrary\LookupException;
use App\OpenLibrary\OpenLibraryClient;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_LIBRARIAN')]
final class OpenLibraryController extends AbstractController
{
    private const SESSION_KEY = 'open_library_import';
    private const REVIEW_DURATION = 900;

    #[Route('/admin/import-isbn', name: 'admin_open_library', methods: ['GET', 'POST'])]
    public function index(Request $request, OpenLibraryClient $openLibrary, CatalogImporter $catalog): Response
    {
        $session = $request->getSession();
        $draft = $session->get(self::SESSION_KEY);
        if ($draft !== null && $draft['createdAt'] + self::REVIEW_DURATION < time()) {
            $session->remove(self::SESSION_KEY);
            $draft = null;
        }

        $rawInput = $draft['rawInput'] ?? '';
        $errors = [];
        $edits = [];
        $selected = [];
        if ($request->isMethod(Request::METHOD_POST)) {
            $action = $request->request->getString('action');
            if (!in_array($action, ['lookup', 'import'], true)
                || !$this->isCsrfTokenValid('open_library_'.$action, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Le formulaire a expiré.');
            }

            if ($action === 'lookup') {
                $rawInput = $request->request->getString('isbns');
                try {
                    $draft = [
                        'token' => bin2hex(random_bytes(16)),
                        'createdAt' => time(),
                        'rawInput' => $rawInput,
                        'books' => $openLibrary->lookup(Isbn::parseList($rawInput)),
                    ];
                    $session->set(self::SESSION_KEY, $draft);

                    return $this->redirectToRoute('admin_open_library', status: Response::HTTP_SEE_OTHER);
                } catch (\InvalidArgumentException|LookupException $exception) {
                    $errors[] = $exception->getMessage();
                }
            } elseif ($draft === null || !hash_equals($draft['token'], $request->request->getString('draft'))) {
                $errors[] = 'L’aperçu a expiré. Retrouvez les fiches avant de confirmer l’import.';
            } else {
                $edits = $request->request->all('edits');
                $selected = $request->request->all('selected');
                $selected = array_values(array_unique(array_filter($selected, 'is_string')));

                if ($selected === [] || count($selected) > Isbn::MAX_BATCH_SIZE) {
                    $errors[] = 'Sélectionnez une à dix fiches dans l’aperçu.';
                } else {
                    $imported = 0;
                    foreach ($selected as $isbn) {
                        $book = $draft['books'][$isbn] ?? null;
                        if ($book === null || !is_array($edits[$isbn] ?? null)) {
                            $errors[] = 'Une fiche sélectionnée ne fait pas partie de cet aperçu.';
                            continue;
                        }

                        try {
                            $catalog->createEdition($book, $edits[$isbn]);
                            unset($draft['books'][$isbn]);
                            ++$imported;
                        } catch (\InvalidArgumentException $exception) {
                            $errors[] = sprintf('%s · %s', $isbn, $exception->getMessage());
                        }
                    }
                    $session->set(self::SESSION_KEY, $draft);
                    if ($imported > 0) {
                        $this->addFlash('success', sprintf('%d édition(s) ajoutée(s) au catalogue.', $imported));
                    }
                    if ($errors === []) {
                        return $this->redirectToRoute('admin_open_library', status: Response::HTTP_SEE_OTHER);
                    }
                }
            }
        }

        $books = $draft['books'] ?? [];
        $existing = $catalog->existingEditions(array_keys($books));
        $matches = [];
        foreach ($books as $isbn => $book) {
            if ($book !== null && !isset($existing[$isbn])) {
                $matches[$isbn] = $catalog->matchingWorks($book->title);
            }
        }

        return $this->render('admin/open_library.html.twig', [
            'rawInput' => $rawInput,
            'books' => $books,
            'existing' => $existing,
            'matches' => $matches,
            'draftToken' => $draft['token'] ?? null,
            'edits' => $edits,
            'selected' => $selected,
            'errors' => $errors,
        ]);
    }
}
