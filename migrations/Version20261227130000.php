<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Remove the sample projects and unused sample client organizations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'DELETE FROM project WHERE client_id IN (SELECT id FROM client WHERE name IN (?, ?, ?, ?)) AND (name IN (?, ?) OR name LIKE ? OR name LIKE ?)',
            ['Ravinala SARL', 'Tsiky Voyages', 'Vanille Export', 'Fanaka Assurances', 'Boutique en ligne', 'Refonte intranet', 'Site vitrine%Ravinala', 'Application de%servation'],
        );

        $this->addSql(
            'DELETE FROM client WHERE name IN (?, ?, ?, ?) AND NOT EXISTS (SELECT 1 FROM app_user WHERE app_user.client_id = client.id) AND NOT EXISTS (SELECT 1 FROM project WHERE project.client_id = client.id) AND NOT EXISTS (SELECT 1 FROM client_invitation WHERE client_invitation.client_id = client.id)',
            ['Ravinala SARL', 'Tsiky Voyages', 'Vanille Export', 'Fanaka Assurances'],
        );
    }

    public function down(Schema $schema): void
    {
        // Demo records are intentionally not restored.
    }
}
