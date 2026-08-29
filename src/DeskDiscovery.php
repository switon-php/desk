<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\ComposerExtra\ComposerExtraInterface;
use Switon\Core\Attribute\Autowired;
use Switon\Core\FilesystemInterface;

use function basename;
use function str_ends_with;
use function str_starts_with;

use const GLOB_ONLYDIR;

/**
 * Default {@see DeskDiscoveryInterface}: collect roots, then load each one.
 *
 * Guidance: a configured path is one desk root unless it ends in `*`, which means one more
 * directory level — several desks sit below it. Only `DESK.md` presence decides whether a
 * directory is a desk; all row parsing and content mounting happens in {@see Desks::load()}.
 */
class DeskDiscovery implements DeskDiscoveryInterface
{
    #[Autowired] protected DesksInterface $desks;
    #[Autowired] protected ComposerExtraInterface $composerExtra;
    #[Autowired] protected FilesystemInterface $filesystem;

    /**
     * Desk roots, highest precedence first. A trailing `*` expands one directory level.
     *
     * @var list<string>
     */
    #[Autowired] protected array $paths = [
        '~/.switon/desks/*',
        '@resources/desks/*',
    ];

    public function discover(): void
    {
        foreach ($this->deskRoots() as $root) {
            $this->desks->load($root);
        }
    }

    /**
     * Every desk root in load order: {@see $paths} first (user, then app), package desks last.
     *
     * Guidance: the first root to declare an id wins, so a user desk shadows a package desk of
     * the same id. {@see Desks::load()} skips a later root that reuses the id.
     *
     * @return list<string>
     */
    protected function deskRoots(): array
    {
        $roots = [];
        foreach ([...$this->paths, ...$this->composerExtra->collect('switon.desks')] as $path) {
            foreach ($this->expand($path) as $root) {
                $roots[] = $root;
            }
        }

        return $roots;
    }

    /**
     * Expand one configured path into desk roots.
     *
     * Guidance: a trailing `/*` means one directory level below the base — each subdirectory is a
     * desk root. Without it the path itself is a desk root. Missing paths yield nothing.
     *
     * @return list<string>
     */
    protected function expand(string $path): array
    {
        if (!str_ends_with($path, '/*')) {
            return $this->filesystem->isDir($path) ? [$path] : [];
        }

        $dirs = [];
        foreach ($this->filesystem->glob($path, GLOB_ONLYDIR) as $dir) {
            if (!str_starts_with(basename($dir), '_')) {
                $dirs[] = $dir;
            }
        }

        return $dirs;
    }
}
