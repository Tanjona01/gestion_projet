<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261230160000 extends AbstractMigration
{
    public function getDescription(): string { return 'Backfill project references on existing activity records.'; }

    public function up(Schema $schema): void
    {
        $projects = $this->connection->fetchAllAssociative('SELECT id, name, image_path FROM project');
        foreach ($projects as $project) {
            $this->addSql(
                'UPDATE site_activity SET project_id = ?, project_image_path = ? WHERE project_id IS NULL AND description LIKE ?',
                [(int) $project['id'], $project['image_path'], '%'.$project['name'].'%'],
            );
        }
    }

    public function down(Schema $schema): void
    {
        $this->addSql('UPDATE site_activity SET project_id = NULL, project_image_path = NULL');
    }
}
