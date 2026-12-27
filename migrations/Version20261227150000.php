<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227150000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add front-office and back-office preview URLs for projects.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('project')->addColumn('front_preview_url', Types::STRING, ['length' => 2048, 'notnull' => false]);
        $schema->getTable('project')->addColumn('back_preview_url', Types::STRING, ['length' => 2048, 'notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('project')->dropColumn('front_preview_url');
        $schema->getTable('project')->dropColumn('back_preview_url');
    }
}
