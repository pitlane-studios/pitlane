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

namespace App\Repository;

use App\Entity\InstanceSettings;
use Doctrine\Persistence\ObjectRepository;

/**
 * @extends ObjectRepository<InstanceSettings>
 */
interface InstanceSettingsRepositoryInterface extends ObjectRepository
{
    /**
     * The settings row, or null on a fresh database.
     */
    public function findSingleton(): ?InstanceSettings;

    /**
     * Inserts the settings row with the entity's defaults unless it already exists. A single
     * statement outside the unit of work: concurrent first reads cannot collide, and nothing else
     * pending in the entity manager is flushed.
     */
    public function insertDefaultsIfMissing(): void;

    /**
     * Persists the settings and flushes them to the database.
     */
    public function save(InstanceSettings $instanceSettings): void;
}
