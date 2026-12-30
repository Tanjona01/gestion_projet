<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add profile and project image paths.'; }

    public function up(Schema $schema): void
    {
        $schema->getTable('app_user')->addColumn('profile_image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
        $schema->getTable('client')->addColumn('image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
        $schema->getTable('project')->addColumn('image_path', Types::STRING, ['length' => 255, 'notnull' => false]);
    }

    public function down(Schema $schema): void
    {
        $schema->getTable('project')->dropColumn('image_path');
        $schema->getTable('client')->dropColumn('image_path');
        $schema->getTable('app_user')->dropColumn('profile_image_path');
    }
}
