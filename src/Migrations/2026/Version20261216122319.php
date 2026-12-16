<?php

declare(strict_types=1);

namespace App\Migrations;

use App\Identity\Domain\Enum\PermissionCode;
use App\Identity\Domain\Enum\RoleCode;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216122319 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Модуль Identity: права ролей (roles.permissions) и сид прав ROLE_ADMIN';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE roles ADD permissions JSON NOT NULL DEFAULT '[]'");

        $permissions = json_encode(
            array_map(
                static fn (PermissionCode $code): string => $code->value,
                PermissionCode::cases(),
            ),
            \JSON_THROW_ON_ERROR,
        );

        $this->addSql(
            'UPDATE roles SET permissions = :permissions WHERE code = :code',
            [
                'permissions' => $permissions,
                'code' => RoleCode::ADMIN->value,
            ],
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE roles DROP permissions');
    }
}
