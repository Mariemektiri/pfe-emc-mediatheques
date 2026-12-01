<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/connexion', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(AuthenticationUtils $authentication): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('app_account');
        }

        $response = $this->render('portal/login.html.twig', [
            'authenticationError' => $authentication->getLastAuthenticationError(),
            'lastEmail' => $authentication->getLastUsername(),
        ]);
        $response->setPrivate();

        return $response;
    }

    #[Route('/mon-compte', name: 'app_account', methods: ['GET'])]
    public function account(): Response
    {
        return $this->redirectToRoute($this->isGranted(User::ROLE_LIBRARIAN) ? 'admin' : 'app_member_area');
    }

    #[Route('/deconnexion', name: 'app_logout', methods: ['GET', 'POST'])]
    public function logout(): never
    {
        throw new \LogicException('Le pare-feu Symfony traite la déconnexion.');
    }
}
