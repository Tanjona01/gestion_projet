<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\DBAL\Types\Types;
use Doctrine\Migrations\AbstractMigration;

final class Version20261227160000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Require client email verification before login.';
    }

    public function up(Schema $schema): void
    {
        $user = $schema->getTable('app_user');
        $user->addColumn('email_verified', Types::BOOLEAN, ['notnull' => true, 'default' => true]);
        $user->addColumn('email_verification_token', Types::STRING, ['length' => 64, 'notnull' => false]);
        $user->addColumn('email_verification_expires_at', Types::DATETIME_IMMUTABLE, ['notnull' => false]);
        $user->addUniqueIndex(['email_verification_token'], 'UNIQ_APP_USER_EMAIL_VERIFICATION_TOKEN');
    }

    public function down(Schema $schema): void
    {
        $user = $schema->getTable('app_user');
        $user->dropIndex('UNIQ_APP_USER_EMAIL_VERIFICATION_TOKEN');
        $user->dropColumn('email_verification_expires_at');
        $user->dropColumn('email_verification_token');
        $user->dropColumn('email_verified');
    }
}
