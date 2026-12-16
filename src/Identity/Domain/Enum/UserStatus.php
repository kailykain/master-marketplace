<?php

declare(strict_types=1);

namespace App\Identity\Domain\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum UserStatus: string implements TranslatableInterface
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

    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $this->label();
    }
}
