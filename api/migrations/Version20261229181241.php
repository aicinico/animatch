<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the optional fields to the adopter profile.
 */
final class Version20261229181241 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the adopter experience, introduction and photo';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE adopter_profile ADD experience TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE adopter_profile ADD introduction TEXT DEFAULT NULL');
        $this->addSql('ALTER TABLE adopter_profile ADD photo_name VARCHAR(32) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE adopter_profile DROP experience');
        $this->addSql('ALTER TABLE adopter_profile DROP introduction');
        $this->addSql('ALTER TABLE adopter_profile DROP photo_name');
    }
}
