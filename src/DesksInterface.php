<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\Core\Attribute\AiEntry;

/**
 * Register a desk directory and mount its resources under `{deskId}.{leaf}`.
 *
 * Guidance: the first root to claim an ID owns it for the lifetime of this catalog.
 *
 * Road-signs:
 * - user, application and package roots: DeskDiscoveryInterface
 * - selectable hosts and prompt segments: ProfilesInterface / SegmentsInterface (switon/agency)
 * - desk skills: SkillsInterface (switon/skill)
 * - search sites: SitesInterface (switon/search)
 * - current thread and host selection: DeskSwitchTool
 *
 * @see \Switon\Desk\Desks
 * @see \Switon\Desk\DeskDiscoveryInterface
 * @see \Switon\Desk\Tool\DeskSwitchTool
 */
#[AiEntry('desk', 'workspace', 'desk-registry')]
interface DesksInterface
{
    /**
     * @throws Exception When no desk carries this id
     */
    public function get(string $id): Desk;

    public function has(string $id): bool;

    /**
     * @return array<string, Desk> Desk id => row
     */
    public function all(): array;

    /**
     * Load one desk directory: register the row and mount its content.
     *
     * Return null for a missing `DESK.md` or missing frontmatter.
     * Loading the same resolved path mounts its resources again. A different
     * path claiming the same ID returns the existing desk unchanged.
     */
    public function load(string $root): ?Desk;
}
