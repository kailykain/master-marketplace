<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\User;

use App\Identity\Domain\Enum\RoleCode;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;

#[AdminRoute(path: '/users/admin', name: 'users_admin')]
final class AdministratorCrudController extends AbstractRoleUserCrudController
{
    public static function role(): RoleCode
    {
        return RoleCode::ADMIN;
    }
}
