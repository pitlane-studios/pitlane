<?php

declare(strict_types=1);

/*
 * This file is part of Pitlane.
 *
 * (c) Maxime Valin
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates the single-row instance_settings table. The row itself is created with its defaults on
 * first read (InstanceSettingsProvider), so a fresh install needs no seed.
 */
final class Version20261206090000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the instance_settings table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(<<<'SQL'
            CREATE TABLE instance_settings (
                id INT NOT NULL,
                community_name VARCHAR(60) NOT NULL,
                default_locale VARCHAR(10) NOT NULL,
                address VARCHAR(255) DEFAULT NULL,
                timezone VARCHAR(64) NOT NULL,
                status_page_enabled BOOLEAN NOT NULL,
                smtp_host VARCHAR(255) DEFAULT NULL,
                smtp_port INT DEFAULT NULL,
                smtp_encryption VARCHAR(10) NOT NULL,
                smtp_username VARCHAR(255) DEFAULT NULL,
                smtp_password_encrypted TEXT DEFAULT NULL,
                smtp_from_address VARCHAR(180) DEFAULT NULL,
                PRIMARY KEY (id)
            )
            SQL);
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE instance_settings');
    }
}
