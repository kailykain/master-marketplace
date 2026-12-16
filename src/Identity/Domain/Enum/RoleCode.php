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

    public function description(): string
    {
        return match ($this) {
            self::ADMIN => 'Полный доступ к административной панели.',
            self::USER => 'Базовая роль зарегистрированного пользователя.',
        };
    }

    public function pluralLabel(): string
    {
        return match ($this) {
            self::ADMIN => 'Администраторы',
            self::USER => 'Зарегистрированные пользователи',
        };
    }

    public function level(): int
    {
        return match ($this) {
            self::ADMIN => 100,
            self::USER => 10,
        };
    }

    /**
     * @return array<string, string> label => value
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
