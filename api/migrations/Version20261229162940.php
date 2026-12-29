<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Adds the screening criteria to the animal table.
 */
final class Version20261229162940 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add the screening criteria';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animal ADD required_outdoor VARCHAR(255) DEFAULT \'NONE\' NOT NULL');
        $this->addSql('ALTER TABLE animal ADD required_housing VARCHAR(255) DEFAULT NULL');
        $this->addSql('ALTER TABLE animal ADD reject_children BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE animal ADD reject_cats BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE animal ADD reject_dogs BOOLEAN DEFAULT false NOT NULL');
        $this->addSql('ALTER TABLE animal ADD max_absence VARCHAR(255) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE animal DROP required_outdoor');
        $this->addSql('ALTER TABLE animal DROP required_housing');
        $this->addSql('ALTER TABLE animal DROP reject_children');
        $this->addSql('ALTER TABLE animal DROP reject_cats');
        $this->addSql('ALTER TABLE animal DROP reject_dogs');
        $this->addSql('ALTER TABLE animal DROP max_absence');
    }
}
