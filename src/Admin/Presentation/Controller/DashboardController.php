<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller;

use App\Admin\Presentation\Controller\Crud\AdminUserCrudController;
use App\Admin\Presentation\Controller\Crud\RoleCrudController;
use App\Admin\Presentation\Controller\Crud\UserUserCrudController;
use App\Identity\Application\Service\ManageableRoles;
use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Enum\RoleCode;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private readonly ManageableRoles $manageableRoles)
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

        $user = $this->getUser();

        if ($user instanceof User) {
            yield MenuItem::section('Пользователи');

            foreach ($this->manageableRoles->manageableRoleCodes($user) as $roleCode) {
                yield MenuItem::linkTo(self::controllerForRole($roleCode), self::menuLabelForRole($roleCode), 'fa fa-user');
            }

            if ($this->isGranted(PermissionCode::ROLE_VIEW->value)) {
                yield MenuItem::linkTo(RoleCrudController::class, 'Роли', 'fa fa-user-shield');
            }
        }

        yield MenuItem::linkToUrl('На сайт', 'fas fa-external-link-alt', '/');
    }

    private static function controllerForRole(RoleCode $roleCode): string
    {
        return match ($roleCode) {
            RoleCode::ADMIN => AdminUserCrudController::class,
            RoleCode::USER => UserUserCrudController::class,
        };
    }

    private static function menuLabelForRole(RoleCode $roleCode): string
    {
        return match ($roleCode) {
            RoleCode::ADMIN => 'Администраторы',
            RoleCode::USER => 'Пользователи',
        };
    }
}
