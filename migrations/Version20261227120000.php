<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227120000 extends AbstractMigration
{
    public function getDescription(): string { return 'Add the site activity log.'; }

    public function up(Schema $schema): void
    {
        $schema->getTable('project')->addColumn('preview_url', Types::STRING, ['length' => 2048, 'notnull' => false]);
        $schema->getTable('project')->addColumn('developer_ids', Types::JSON, ['notnull' => true, 'default' => '[]']);
        $activity = $schema->createTable('site_activity');
        $activity->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $activity->addColumn('description', Types::STRING, ['length' => 180]);
        $activity->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $activity->setPrimaryKey(['id']);
        $activity->addIndex(['created_at'], 'IDX_SITE_ACTIVITY_CREATED');
    }

    public function down(Schema $schema): void { $schema->dropTable('site_activity'); $schema->getTable('project')->dropColumn('preview_url'); $schema->getTable('project')->dropColumn('developer_ids'); }
}
