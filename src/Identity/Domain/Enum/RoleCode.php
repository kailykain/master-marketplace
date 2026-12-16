<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

enum RoleCode: string
{
    case ADMIN = 'ROLE_ADMIN';
    case USER = 'ROLE_USER';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN => 'Администратор',
            self::USER => 'Зарегистрированный пользователь',
        };
    }

    /**
     * Уровень роли для правила «создавать роли своего уровня и ниже».
     */
    public function level(): int
    {
        return match ($this) {
            self::ADMIN => 100,
            self::USER => 10,
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'Полный доступ к административной панели.',
            self::USER => 'Базовая роль зарегистрированного пользователя.',
        };
    }
}
