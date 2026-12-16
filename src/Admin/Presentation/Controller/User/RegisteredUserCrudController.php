<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\User;

use App\Identity\Domain\Enum\RoleCode;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;

#[AdminRoute(path: '/users/user', name: 'users_user')]
final class RegisteredUserCrudController extends AbstractRoleUserCrudController
{
    public static function role(): RoleCode
    {
        return RoleCode::USER;
    }
}
