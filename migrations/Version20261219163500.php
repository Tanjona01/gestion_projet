<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219163500 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Replace the ROLE_USER account role with ROLE_DEVELOPER.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'UPDATE app_user SET roles = REPLACE(roles, \'"ROLE_USER"\', \'"ROLE_DEVELOPER"\') WHERE roles LIKE \'%"ROLE_USER"%\''
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql(
            'UPDATE app_user SET roles = REPLACE(roles, \'"ROLE_DEVELOPER"\', \'"ROLE_USER"\') WHERE roles LIKE \'%"ROLE_DEVELOPER"%\''
        );
    }
}
