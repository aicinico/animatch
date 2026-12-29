<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the search location to the adopter profile.
 */
final class Version20261229175934 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the adopter location and search radius';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE adopter_profile ADD city VARCHAR(100) DEFAULT NULL');
        $this->addSql('ALTER TABLE adopter_profile ADD latitude DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE adopter_profile ADD longitude DOUBLE PRECISION DEFAULT NULL');
        $this->addSql('ALTER TABLE adopter_profile ADD search_radius INT DEFAULT 50 NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE adopter_profile DROP city');
        $this->addSql('ALTER TABLE adopter_profile DROP latitude');
        $this->addSql('ALTER TABLE adopter_profile DROP longitude');
        $this->addSql('ALTER TABLE adopter_profile DROP search_radius');
    }
}
