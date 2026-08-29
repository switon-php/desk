<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\Agency\ProfilesInterface;
use Switon\Agency\SegmentsInterface;
use Switon\Ai\Profile;
use Switon\Core\Attribute\Autowired;
use Switon\Core\FilesystemInterface;
use Switon\Core\Lazy;
use Switon\Search\SitesInterface;
use Switon\Skill\SkillsInterface;
use Switon\Yaml\FrontmatterReaderInterface;

use function basename;
use function dirname;
use function str_replace;

/**
 * Default {@see DesksInterface}: a registry that loads desks one root at a time.
 *
 * Guidance: {@see load()} reads one `{root}/DESK.md` and mounts that directory's content.
 * {@see DeskDiscovery} visits user desks, then app desks, then package desks. The first directory
 * to declare an id owns it. A later directory with the same id and a different path is skipped.
 *
 * @see \Switon\Desk\DesksInterface
 */
class Desks implements DesksInterface
{
    protected const string CUSTOMIZE_SEED = '@switon/desk/resources/customize.md';

    #[Autowired] protected FrontmatterReaderInterface $frontmatterReader;
    #[Autowired] protected FilesystemInterface $filesystem;
    /** Lazy: {@see \Switon\Agency\Profiles} / {@see \Switon\Agency\Segments} receive mounts; avoid construct-time cycle. */
    #[Autowired] protected ProfilesInterface|Lazy $profiles;
    #[Autowired] protected SegmentsInterface|Lazy $segments;
    #[Autowired] protected SkillsInterface $skills;
    #[Autowired] protected SitesInterface $sites;

    /** @var array<string, Desk> Desk id => row */
    protected array $desks = [];

    public function get(string $id): Desk
    {
        if (!isset($this->desks[$id])) {
            Exception::raise('Desk "{id}" not found.', ['id' => $id]);
        }

        return $this->desks[$id];
    }

    public function has(string $id): bool
    {
        return isset($this->desks[$id]);
    }

    public function all(): array
    {
        return $this->desks;
    }

    /**
     * Load one desk directory: register the row and mount its content.
     *
     * Guidance: the first load for an id wins. A later directory declaring the same id with a
     * different path is skipped — this loader never merges two directories into one desk.
     * Re-loading the same path mounts that directory again.
     */
    public function load(string $root): ?Desk
    {
        $root = $this->filesystem->resolve($root);
        $desk = $this->readDesk($root);
        if ($desk === null) {
            return null;
        }

        $existing = $this->desks[$desk->id] ?? null;
        if ($existing !== null && $existing->path !== $root) {
            return $existing;
        }

        $desk->path = $root;
        $this->desks[$desk->id] = $desk;

        $this->mount($root, $desk->id);

        return $desk;
    }

    /** Mount this desk's own rows, then its customize profile. */
    protected function mount(string $root, string $deskId): void
    {
        $this->mountSegments($root, $deskId);
        $this->mountProfiles($root, $deskId);
        $this->mountSkills($root, $deskId);
        $this->mountSites($root, $deskId);

        $this->profiles->set($this->materializeCustomizeProfile($this->get($deskId)));
    }

    protected function mountSkills(string $root, string $deskId): void
    {
        foreach ($this->filesystem->glob($root . '/skills/*/SKILL.md') as $file) {
            if (($skill = $this->skills->load(dirname($file))) !== null) {
                $skill->id = $deskId . '.' . $skill->id;
                $this->skills->set($skill);
            }
        }
    }

    protected function mountSites(string $root, string $deskId): void
    {
        $dir = $root . '/sites';
        foreach ($this->filesystem->glob($dir . '/*.yml') as $file) {
            $site = $this->sites->load($file);
            $site->id = $deskId . '.' . $site->id;
            $this->sites->set($site);
        }
    }

    protected function mountProfiles(string $root, string $deskId): void
    {
        foreach ($this->filesystem->glob($root . '/agents/*.md') as $file) {
            if (($profile = $this->profiles->load($file)) !== null) {
                $profile->id = $deskId . '.' . $profile->id;
                $this->profiles->set($profile);
            }
        }
    }

    protected function mountSegments(string $root, string $deskId): void
    {
        foreach ($this->filesystem->glob($root . '/agents/segments/*.md') as $file) {
            if (($segment = $this->segments->load($file)) !== null) {
                $segment->id = $deskId . '.' . $segment->id;
                $this->segments->set($segment);
            }
        }
    }

    /** One `{deskId}.customize` row from the shared seed, with this desk's id, description, and paths filled in. */
    protected function materializeCustomizeProfile(Desk $desk): Profile
    {
        $markdown = str_replace(
            ['{{desk_id}}', '{{desk_description}}', '{{desk_path}}', '{{desk_package}}'],
            [
                $desk->id,
                $desk->description,
                '~/.switon/desks/' . $desk->id,
                '`' . $desk->path . '`',
            ],
            $this->filesystem->read(self::CUSTOMIZE_SEED),
        );

        $doc = $this->frontmatterReader->parse($markdown);
        if ($doc === null) {
            Exception::raise('Customize seed "{path}" has no frontmatter.', ['path' => self::CUSTOMIZE_SEED]);
        }
        $meta = $doc->meta;
        $meta['prompt'] = $doc->body;
        $meta['id'] = $desk->id . '.' . $meta['id'];

        return Profile::decode($meta);
    }

    /** Parse `<root>/DESK.md`; null for a missing file or missing frontmatter. */
    protected function readDesk(string $root): ?Desk
    {
        $path = $root . '/' . DeskDiscoveryInterface::DESK_FILE;
        if (!$this->filesystem->isFile($path)) {
            return null;
        }

        $doc = $this->frontmatterReader->read($path);
        if ($doc === null) {
            return null;
        }

        /** @var array<string, mixed> $meta */
        $meta = $doc->meta;
        $meta['id'] ??= basename($root);

        return Desk::of($meta);
    }
}
