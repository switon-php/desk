<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\Ai\Profile;

/**
 * Desk metadata from `DESK.md` and the directory that owns it.
 *
 * Selectable profiles under `{deskId}.` supply the hosts. {@see Profile::$skills}
 * controls which skills appear in the prompt. The skill catalog stays global.
 *
 * @see \Switon\Desk\DesksInterface::load()
 */
class Desk
{
    public function __construct(
        public string $id = '',
        public string $description = '',
        /** UI-only: emoji or semantic slug for the desk picker. */
        public string $icon = '',
        /** Picker order. Larger values sort earlier; default 0; negative values sort later. */
        public int    $order = 0,
        /** Resolved directory containing `DESK.md`, supplied by the loader. */
        public string $path = '',
    ) {
    }

    /**
     * Disk row: frontmatter supplies identity, description, icon, and order.
     *
     * Guidance: no type guards — <code>DESK.md</code> is authored YAML, so a wrong scalar surfaces at
     * the typed property. `$path` comes from where the file lives, not from frontmatter.
     *
     * @param array<string, mixed> $data
     */
    public static function of(array $data): self
    {
        /** @var array{id?: string, description?: string, icon?: string, order?: int} $data */
        return new self(
            id: $data['id'] ?? '',
            description: $data['description'] ?? '',
            icon: $data['icon'] ?? '',
            order: $data['order'] ?? 0,
        );
    }
}
