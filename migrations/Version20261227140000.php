<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add project completion dates, editable stages, and project documents.';
    }

    public function up(Schema $schema): void
    {
        $schema->getTable('project')->addColumn('finished_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);

        $stages = $schema->createTable('project_stage');
        $stages->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $stages->addColumn('project_id', Types::INTEGER);
        $stages->addColumn('title', Types::STRING, ['length' => 180]);
        $stages->addColumn('description', Types::TEXT, ['notnull' => false]);
        $stages->addColumn('status', Types::STRING, ['length' => 24, 'default' => 'pending']);
        $stages->addColumn('position', Types::INTEGER);
        $stages->addColumn('due_date', Types::DATE_IMMUTABLE, ['notnull' => false]);
        $stages->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $stages->addColumn('completed_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $stages->setPrimaryKey(['id']);
        $stages->addIndex(['project_id', 'position'], 'IDX_PROJECT_STAGE_ORDER');
        $stages->addForeignKeyConstraint('project', ['project_id'], ['id'], ['onDelete' => 'CASCADE']);

        $documents = $schema->createTable('project_document');
        $documents->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $documents->addColumn('project_id', Types::INTEGER);
        $documents->addColumn('kind', Types::STRING, ['length' => 24]);
        $documents->addColumn('original_name', Types::STRING, ['length' => 255]);
        $documents->addColumn('storage_name', Types::STRING, ['length' => 80]);
        $documents->addColumn('mime_type', Types::STRING, ['length' => 180]);
        $documents->addColumn('size', Types::INTEGER);
        $documents->addColumn('created_at', Types::DATETIME_IMMUTABLE);
        $documents->setPrimaryKey(['id']);
        $documents->addUniqueIndex(['storage_name'], 'UNIQ_PROJECT_DOCUMENT_STORAGE');
        $documents->addIndex(['project_id', 'kind'], 'IDX_PROJECT_DOCUMENT_PROJECT_KIND');
        $documents->addForeignKeyConstraint('project', ['project_id'], ['id'], ['onDelete' => 'CASCADE']);
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('project_document');
        $schema->dropTable('project_stage');
        $schema->getTable('project')->dropColumn('finished_at');
    }
}
