<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

enum PermissionCode: string
{
    case ADMIN_ACCESS = 'admin.access';
    case ADMIN_USERS_VIEW = 'admin.users.view';
    case ADMIN_USERS_CREATE = 'admin.users.create';
    case ADMIN_USERS_EDIT = 'admin.users.edit';
    case ADMIN_USERS_DELETE = 'admin.users.delete';
    case ADMIN_ROLES_MANAGE = 'admin.roles.manage';

    public function label(): string
    {
        return match ($this) {
            self::ADMIN_ACCESS => 'Доступ в административную панель',
            self::ADMIN_USERS_VIEW => 'Просмотр пользователей',
            self::ADMIN_USERS_CREATE => 'Создание пользователей',
            self::ADMIN_USERS_EDIT => 'Редактирование пользователей',
            self::ADMIN_USERS_DELETE => 'Удаление пользователей',
            self::ADMIN_ROLES_MANAGE => 'Управление правами ролей',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::ADMIN_ACCESS => 'Возможность входить в административную панель и видеть дашборд.',
            self::ADMIN_USERS_VIEW => 'Просмотр списка и карточки пользователей.',
            self::ADMIN_USERS_CREATE => 'Создание пользователей в разрешённых группах ролей.',
            self::ADMIN_USERS_EDIT => 'Изменение email, статуса и пароля пользователей.',
            self::ADMIN_USERS_DELETE => 'Мягкое удаление пользователей (кроме себя).',
            self::ADMIN_ROLES_MANAGE => 'Назначение и снятие прав у существующих ролей.',
        };
    }

    /**
     * @return array<string, string> label => value (для EasyAdmin ChoiceField)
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
