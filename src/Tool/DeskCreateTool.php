<?php

declare(strict_types=1);

namespace Switon\Desk\Tool;

use Switon\Desk\Event\DeskCreated;
use Switon\Desk\DeskDiscoveryInterface;
use Switon\Desk\DesksInterface;
use Switon\Core\Attribute\AiEntry;
use Switon\Core\Attribute\Autowired;
use Switon\Eventing\EventDispatcherInterface;
use Switon\Tooling\Exception\ArgumentRequiredException;
use Switon\Tooling\AbstractTool;
use Switon\Ai\AgentInterface;
use Switon\Ai\Exception\ToolInvalidArgumentException;
use Switon\Ai\ToolCall;
use Switon\Ai\ToolSchema;

use function trim;

/**
 * Rediscover desks and emit DeskCreated for a registered ID.
 *
 * Guidance: write the directory before calling `desk_create`. The tool leaves the thread unchanged.
 *
 * Road-signs:
 * - catalog refresh: DeskDiscoveryInterface
 * - UI notification: DeskCreated
 * - activate on the current thread: DeskSwitchTool
 */
#[AiEntry('desk-create', 'create-desk')]
class DeskCreateTool extends AbstractTool
{
    #[Autowired] protected DesksInterface $desks;
    #[Autowired] protected DeskDiscoveryInterface $deskDiscovery;
    #[Autowired] protected EventDispatcherInterface $eventDispatcher;

    public function schema(string $name): ?ToolSchema
    {
        return $this->schema ??= new ToolSchema(
            $this,
            description: 'Notify the UI that a desk was created (or is ready). Refreshes catalog affordances; does not open a thread.',
            properties: [
                'desk' => [
                    'type' => 'string',
                    'description' => 'Desk id that now exists (e.g. after writing ~/.switon/desks/{id}/).',
                ],
                'reason' => [
                    'type' => 'string',
                    'description' => 'Optional one-line why (shown in tool trace).',
                ],
            ],
            required: ['desk'],
        );
    }

    public function call(AgentInterface $agent, ToolCall $call, array $arguments): mixed
    {
        $deskId = trim($arguments['desk']);
        if ($deskId === '') {
            ArgumentRequiredException::raise('desk is required.', ['field' => 'desk']);
        }

        $this->deskDiscovery->discover();
        if (!$this->desks->has($deskId)) {
            ToolInvalidArgumentException::raise(
                'Unknown desk: ' . $deskId,
                ['field' => 'desk', 'desk' => $deskId],
            );
        }

        $this->eventDispatcher->dispatch(new DeskCreated($agent, $deskId));

        $result = ['desk' => $deskId];
        $reason = trim((string)($arguments['reason'] ?? ''));
        if ($reason !== '') {
            $result['reason'] = $reason;
        }

        return $result;
    }
}
