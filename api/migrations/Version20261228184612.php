<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the dog details to the animal table.
 */
final class Version20261228184612 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the dog details';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animal ADD size VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD energy_level VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD house_trained BOOLEAN DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD good_recall BOOLEAN DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD walks_on_leash BOOLEAN DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD can_stay_alone BOOLEAN DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD dog_category VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animal DROP size');
        $this->addSql('ALTER TABLE animal DROP energy_level');
        $this->addSql('ALTER TABLE animal DROP house_trained');
        $this->addSql('ALTER TABLE animal DROP good_recall');
        $this->addSql('ALTER TABLE animal DROP walks_on_leash');
        $this->addSql('ALTER TABLE animal DROP can_stay_alone');
        $this->addSql('ALTER TABLE animal DROP dog_category');
    }
}
