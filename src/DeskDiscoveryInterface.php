<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\Core\Attribute\AiEntry;

/**
 * Discover desk roots in user, application and package order.
 *
 * Guidance: a trailing `/*` scans one level of subdirectories, skipping names starting with `_`.
 *
 * Road-signs:
 * - user and application desks: `~/.switon/desks/*` / `@resources/desks/*`
 * - package roots: `extra.switon.desks`
 * - resource mounting and duplicate IDs: DesksInterface
 * - discovery after writing a new desk: DeskCreateTool
 *
 * @see \Switon\Desk\DeskDiscovery
 * @see \Switon\Desk\DesksInterface::load()
 */
#[AiEntry('desk', 'desk-discovery', 'desk-loading')]
interface DeskDiscoveryInterface
{
    /** Directory marker: a subdirectory is a desk only when it carries this file. */
    public const string DESK_FILE = 'DESK.md';

    /**
     * Load every desk found under the configured roots.
     *
     * Guidance: rediscovery reloads the original directory and skips other roots claiming its ID.
     */
    public function discover(): void;
}
