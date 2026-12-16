<?php

declare(strict_types=1);

namespace App\Identity\Domain\Constraint;

use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_METHOD)]
final class UniqueUserEmail extends Constraint
{
    public string $message = 'Пользователь с email "{{ value }}" уже существует.';
}
