<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261219124700 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Normalize clients and projects, associate accounts, and add client invitations.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE client (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(180) NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_CLIENT_NAME (name), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE project (id INT AUTO_INCREMENT NOT NULL, client_id INT NOT NULL, name VARCHAR(180) NOT NULL, status VARCHAR(24) NOT NULL, progress INT NOT NULL, deadline DATE NOT NULL, color VARCHAR(20) NOT NULL, initials VARCHAR(4) NOT NULL, team JSON NOT NULL, created_at DATETIME NOT NULL, INDEX IDX_PROJECT_CLIENT (client_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE client_invitation (id INT AUTO_INCREMENT NOT NULL, client_id INT NOT NULL, email VARCHAR(180) NOT NULL, token_hash VARCHAR(64) NOT NULL, expires_at DATETIME NOT NULL, used_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_CLIENT_INVITATION_TOKEN (token_hash), INDEX IDX_CLIENT_INVITATION_CLIENT (client_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE app_user ADD client_id INT DEFAULT NULL');

        foreach (['Ravinala SARL', 'Tsiky Voyages', 'Vanille Export', 'Fanaka Assurances'] as $name) {
            $this->addSql('INSERT INTO client (name, created_at) VALUES (?, CURRENT_TIMESTAMP)', [$name]);
        }

        $this->addSql('INSERT INTO client (name, created_at) SELECT DISTINCT old_user.company_name, CURRENT_TIMESTAMP FROM app_user old_user WHERE old_user.company_name IS NOT NULL AND old_user.company_name <> \'\' AND NOT EXISTS (SELECT 1 FROM client WHERE client.name = old_user.company_name)');

        $this->addDemoProject('Site vitrine Hôtel Ravinala', 'Ravinala SARL', 'in_progress', 65, '2027-01-15', 'violet', 'HR', ['TN', 'AR']);
        $this->addDemoProject('Application de réservation', 'Tsiky Voyages', 'review', 90, '2026-12-30', 'bleu', 'TV', ['TN', 'MV', 'AR']);
        $this->addDemoProject('Boutique en ligne', 'Vanille Export', 'pending', 20, '2027-02-28', 'orange', 'VE', ['TN', 'MV']);
        $this->addDemoProject('Refonte intranet', 'Fanaka Assurances', 'done', 100, '2026-11-30', 'vert', 'FA', ['TN', 'AR']);

        $this->addSql('UPDATE app_user SET client_id = (SELECT id FROM client WHERE client.name = app_user.company_name) WHERE company_name IS NOT NULL AND company_name <> \'\'');
        $this->addSql('ALTER TABLE project ADD CONSTRAINT FK_PROJECT_CLIENT FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE client_invitation ADD CONSTRAINT FK_CLIENT_INVITATION_CLIENT FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE app_user ADD INDEX IDX_APP_USER_CLIENT (client_id), ADD CONSTRAINT FK_APP_USER_CLIENT FOREIGN KEY (client_id) REFERENCES client (id) ON DELETE SET NULL, DROP company_name');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user ADD company_name VARCHAR(180) DEFAULT NULL');
        $this->addSql('UPDATE app_user SET company_name = (SELECT name FROM client WHERE client.id = app_user.client_id) WHERE client_id IS NOT NULL');
        $this->addSql('ALTER TABLE app_user DROP FOREIGN KEY FK_APP_USER_CLIENT, DROP INDEX IDX_APP_USER_CLIENT, DROP client_id');
        $this->addSql('DROP TABLE client_invitation');
        $this->addSql('DROP TABLE project');
        $this->addSql('DROP TABLE client');
    }

    private function addDemoProject(
        string $name,
        string $clientName,
        string $status,
        int $progress,
        string $deadline,
        string $color,
        string $initials,
        array $team,
    ): void {
        $this->addSql(
            'INSERT INTO project (client_id, name, status, progress, deadline, color, initials, team, created_at) SELECT id, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP FROM client WHERE name = ?',
            [$name, $status, $progress, $deadline, $color, $initials, json_encode($team, JSON_THROW_ON_ERROR), $clientName],
        );
    }
}
