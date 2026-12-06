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

use App\DriverCode\DriverCodeGenerator;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

use function Symfony\Component\String\u;

/**
 * Adds the display name, driver code and interface language to users. Existing accounts get the
 * e-mail's local part as name and a code derived from it, with the same rule new accounts use
 * (DriverCodeGenerator), de-duplicated in id order.
 */
final class Version20261206090100 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Add name, driver_code and locale to users, back-filled for existing accounts';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE users ADD name VARCHAR(50) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD driver_code VARCHAR(3) DEFAULT NULL');
        $this->addSql('ALTER TABLE users ADD locale VARCHAR(10) DEFAULT NULL');

        $takenCodes = [];
        foreach ($this->connection->fetchAllAssociative('SELECT id, email FROM users ORDER BY id') as $row) {
            $name = u((string) $row['email'])->before('@')->truncate(50)->toString();
            $driverCode = DriverCodeGenerator::derive(
                $name,
                static fn (string $code): bool => isset($takenCodes[$code]),
            );
            $takenCodes[$driverCode] = true;

            $this->addSql(
                'UPDATE users SET name = :name, driver_code = :driver_code WHERE id = :id',
                ['name' => $name, 'driver_code' => $driverCode, 'id' => $row['id']],
            );
        }

        $this->addSql('ALTER TABLE users ALTER name SET NOT NULL');
        $this->addSql('ALTER TABLE users ALTER driver_code SET NOT NULL');
        $this->addSql('CREATE UNIQUE INDEX uniq_user_driver_code ON users (driver_code)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX uniq_user_driver_code');
        $this->addSql('ALTER TABLE users DROP name');
        $this->addSql('ALTER TABLE users DROP driver_code');
        $this->addSql('ALTER TABLE users DROP locale');
    }
}
