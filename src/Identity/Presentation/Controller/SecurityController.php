<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Controller;

use App\Identity\Domain\Enum\PermissionCode;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET'])]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute(
                $this->isGranted(PermissionCode::ADMIN_ACCESS->value) ? 'admin' : 'homepage'
            );
        }

        return $this->render('@Identity/security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => $authenticationUtils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/login_check', name: 'app_login_check', methods: ['POST'])]
    public function loginCheck(): never
    {
        throw new \LogicException('Этот маршрут обрабатывается form_login-аутентификатором.');
    }
}
