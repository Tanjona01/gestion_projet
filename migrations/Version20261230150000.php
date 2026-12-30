<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230150000 extends AbstractMigration
{
    public function getDescription(): string { return 'Keep project images on activity records and link earlier project events.'; }

    public function up(Schema $schema): void
    {
        $schema->getTable('site_activity')->addColumn('project_image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('site_activity')->dropColumn('project_image_path');
    }
}
