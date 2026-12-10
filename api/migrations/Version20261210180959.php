<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Renames app_user.is_verified to email_verified (clearer once shelters
 * get their own validation by the admin).
 */
final class Version20261210180959 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename app_user.is_verified to email_verified';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user RENAME COLUMN is_verified TO email_verified');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE app_user RENAME COLUMN email_verified TO is_verified');
    }
}
