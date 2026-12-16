<?php

declare(strict_types=1);

namespace App\Identity\Domain\Constraint;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class UniqueUserEmailValidator extends ConstraintValidator
{
    public function __construct(private readonly UserRepositoryInterface $users)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueUserEmail) {
            throw new UnexpectedTypeException($constraint, UniqueUserEmail::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $existing = $this->users->findOneByEmail($value);

        if (null === $existing) {
            return;
        }

        $entity = $this->context->getObject();

        if ($entity instanceof User && null !== $entity->getId() && $entity->getId() === $existing->getId()) {
            return;
        }

        $this->context
            ->buildViolation($constraint->message)
            ->setParameter('{{ value }}', $value)
            ->addViolation();
    }
}
