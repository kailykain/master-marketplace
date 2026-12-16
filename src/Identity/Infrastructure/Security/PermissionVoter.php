<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Enum\RoleCode;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Проверяет права ролей пользователя по enum-кодам PermissionCode.
 *
 * @extends Voter<string, mixed>
 */
final class PermissionVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return null !== PermissionCode::tryFrom($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        // Супер-админ всегда имеет полный доступ (страховка от самоблокировки).
        if ($user->hasRole(RoleCode::ADMIN->value)) {
            return true;
        }

        foreach ($user->getRoleEntities() as $role) {
            if ($role->hasPermission($attribute)) {
                return true;
            }
        }

        return false;
    }
}
