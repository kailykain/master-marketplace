<?php

declare(strict_types=1);

namespace App\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261216133000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Identity: права ролей (roles.permissions) и стартовые права ROLE_ADMIN';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE roles ADD permissions JSON NOT NULL DEFAULT \'[]\'');
        $this->addSql('ALTER TABLE roles ALTER permissions DROP DEFAULT');

        $this->addSql(<<<'SQL'
            UPDATE roles
            SET permissions = '["USER_VIEW","USER_CREATE","USER_EDIT","USER_DELETE","ROLE_VIEW","ROLE_MANAGE"]'
            WHERE code = 'ROLE_ADMIN'
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE roles DROP COLUMN permissions');
    }
}
