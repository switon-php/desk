<?php

declare(strict_types=1);

namespace Switon\Desk;

use Switon\Core\Attribute\Autowired;
use Switon\Core\ContainerInterface;
use Switon\Core\ServiceProviderInterface;

/**
 * Discovers desks into the catalog at boot.
 *
 * {@see DeskDiscoveryInterface} finds the roots and {@see DesksInterface} mounts their resources.
 */
class ServiceProvider implements ServiceProviderInterface
{
    #[Autowired] protected DeskDiscoveryInterface $deskDiscovery;

    public function register(ContainerInterface $container): void
    {
    }

    public function boot(): void
    {
        $this->deskDiscovery->discover();
    }
}
