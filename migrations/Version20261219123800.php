<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219123800 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Associate client accounts with their company.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('app_user')->addColumn('company_name', Types::STRING, [
            'length' => 180,
            'notnull' => false,
        ]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('app_user')->dropColumn('company_name');
    }
}
