<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\Entity\User;
use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Service\RoleHierarchy;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, mixed>
 */
final class PermissionVoter extends Voter
{
    public function __construct(private readonly RoleHierarchy $roleHierarchy)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return null !== PermissionCode::tryFrom($attribute);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $permission = PermissionCode::tryFrom($attribute);

        if (null === $permission) {
            return false;
        }

        $actor = $token->getUser();

        if (!$actor instanceof User || !$actor->isActive()) {
            return false;
        }

        if (!$this->hasPermission($actor, $permission)) {
            return false;
        }

        if ($subject instanceof User) {
            if ($subject->isDeleted()) {
                return false;
            }

            if (!$this->roleHierarchy->canManageUser($actor, $subject)) {
                return false;
            }
        }

        return true;
    }

    private function hasPermission(User $user, PermissionCode $permission): bool
    {
        foreach ($user->getRoleEntities() as $role) {
            if ($role->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }
}
