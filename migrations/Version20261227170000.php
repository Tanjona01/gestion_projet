<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create client accounts only after email verification.';
    }

    public function up(Schema $schema): void
    {
        $table = $schema->createTable('pending_client_registration');
        $table->addColumn('id', Types::INTEGER, ['autoincrement' => true]);
        $table->addColumn('email', Types::STRING, ['length' => 180]);
        $table->addColumn('full_name', Types::STRING, ['length' => 120]);
        $table->addColumn('password_hash', Types::STRING, ['length' => 255]);
        $table->addColumn('verification_token', Types::STRING, ['length' => 64]);
        $table->addColumn('expires_at', Types::DATETIME_IMMUTABLE);
        $table->setPrimaryKey(['id']);
        $table->addUniqueIndex(['email'], 'UNIQ_PENDING_CLIENT_REGISTRATION_EMAIL');
        $table->addUniqueIndex(['verification_token'], 'UNIQ_PENDING_CLIENT_REGISTRATION_TOKEN');
    }

    public function down(Schema $schema): void
    {
        $schema->dropTable('pending_client_registration');
    }
}
