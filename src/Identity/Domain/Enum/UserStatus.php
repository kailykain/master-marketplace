<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case BLOCKED = 'blocked';
    case DELETED = 'deleted';

    public function isActive(): bool
    {
        return self::ACTIVE === $this;
    }

    public function isDeleted(): bool
    {
        return self::DELETED === $this;
    }

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'Активен',
            self::BLOCKED => 'Заблокирован',
            self::DELETED => 'Удалён',
        };
    }
}
