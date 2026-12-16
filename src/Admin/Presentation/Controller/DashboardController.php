<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller;

use App\Admin\Presentation\Controller\User\AbstractRoleUserCrudController;
use App\Admin\Presentation\Controller\User\AdministratorCrudController;
use App\Admin\Presentation\Controller\User\RegisteredUserCrudController;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Service\RoleHierarchy;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('admin.access')]
final class DashboardController extends AbstractDashboardController
{
    /** @var list<class-string<AbstractRoleUserCrudController>> */
    private const USER_CRUD_CONTROLLERS = [
        AdministratorCrudController::class,
        RegisteredUserCrudController::class,
    ];

    public function __construct(private readonly RoleHierarchy $roleHierarchy)
    {
    }

    public function index(): Response
    {
        return parent::index();
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('MasterMP');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Дашборд', 'fa fa-home');

        $userItems = [];

        if ($this->isGranted(PermissionCode::ADMIN_USERS_VIEW->value)) {
            $actor = $this->getUser();

            if ($actor instanceof User) {
                foreach (self::USER_CRUD_CONTROLLERS as $controller) {
                    if ($this->roleHierarchy->canManageRole($actor, $controller::role())) {
                        $userItems[] = MenuItem::linkTo(
                            $controller,
                            $controller::role()->pluralLabel(),
                            'fa fa-users',
                        );
                    }
                }
            }
        }

        if ([] !== $userItems) {
            yield MenuItem::subMenu('Пользователи', 'fa fa-users')->setSubItems($userItems);
        }

        if ($this->isGranted(PermissionCode::ADMIN_ROLES_MANAGE->value)) {
            yield MenuItem::linkTo(RoleCrudController::class, 'Роли и права', 'fa fa-shield-halved');
        }

        yield MenuItem::linkToUrl('На сайт', 'fas fa-external-link-alt', '/');
    }
}
