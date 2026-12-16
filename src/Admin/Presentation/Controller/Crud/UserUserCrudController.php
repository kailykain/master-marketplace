<?php

declare(strict_types=1);

namespace App\Admin\Presentation\Controller\Crud;

use App\Identity\Domain\Enum\RoleCode;

final class UserUserCrudController extends AbstractUserCrudController
{
    protected static function roleCode(): RoleCode
    {
        return RoleCode::USER;
    }

    protected static function entityLabelSingular(): string
    {
        return 'Пользователь';
    }

    protected static function entityLabelPlural(): string
    {
        return 'Пользователи';
    }
}
