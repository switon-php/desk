<?php

declare(strict_types=1);

namespace Switon\Desk\Tests;

use Switon\Core\PathAliasInterface;
use Switon\Eventing\EventDispatcherInterface;
use Switon\Testing\EventDispatcher;

abstract class TestCase extends \Switon\Testing\TestCase
{
    protected EventDispatcher $events;

    protected function setUpContainer(): void
    {
        $this->container->get(PathAliasInterface::class)->set('@switon/desk', dirname(__DIR__));
        $this->events = $this->container->get(EventDispatcherInterface::class);
    }
}
