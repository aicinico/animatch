<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the shelter location (PostGIS point, GPS coordinates).
 */
final class Version20261216193841 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the advertiser location';
    }

    public function up(Schema $schema): void
    {
        // The test database is created by Doctrine, without PostGIS: enable it
        $this->addSql('CREATE EXTENSION IF NOT EXISTS postgis');
        $this->addSql('ALTER TABLE advertiser ADD location geography(POINT, 4326) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE advertiser DROP location');
    }
}
