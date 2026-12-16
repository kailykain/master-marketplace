<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

enum PermissionCode: string
{
    case USER_VIEW = 'USER_VIEW';
    case USER_CREATE = 'USER_CREATE';
    case USER_EDIT = 'USER_EDIT';
    case USER_DELETE = 'USER_DELETE';
    case ROLE_VIEW = 'ROLE_VIEW';
    case ROLE_MANAGE = 'ROLE_MANAGE';

    public function label(): string
    {
        return match ($this) {
            self::USER_VIEW => 'Просмотр пользователей',
            self::USER_CREATE => 'Создание пользователей',
            self::USER_EDIT => 'Редактирование пользователей',
            self::USER_DELETE => 'Удаление пользователей',
            self::ROLE_VIEW => 'Просмотр ролей',
            self::ROLE_MANAGE => 'Управление правами ролей',
        };
    }

    public function group(): string
    {
        return match ($this) {
            self::USER_VIEW, self::USER_CREATE, self::USER_EDIT, self::USER_DELETE => 'Пользователи',
            self::ROLE_VIEW, self::ROLE_MANAGE => 'Роли',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function choices(): array
    {
        $choices = [];

        foreach (self::cases() as $case) {
            $choices[$case->label()] = $case->value;
        }

        return $choices;
    }
}
