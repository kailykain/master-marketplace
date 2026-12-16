<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\Crud;

use App\Identity\Domain\Enum\RoleCode;

final class AdminUserCrudController extends AbstractUserCrudController
{
    protected static function roleCode(): RoleCode
    {
        return RoleCode::ADMIN;
    }

    protected static function entityLabelSingular(): string
    {
        return 'Администратор';
    }

    protected static function entityLabelPlural(): string
    {
        return 'Администраторы';
    }
}
