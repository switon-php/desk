<?php

declare(strict_types=1);

namespace Switon\Desk\Event;

use JsonSerializable;
use Switon\Ai\AgentInterface;
use Switon\Core\SenderAwareInterface;
use Switon\Eventing\Attribute\EventLevel;
use Switon\Eventing\Severity;

/**
 * Emitted after {@see \Switon\Desk\Tool\DeskCreateTool}: a desk id exists on disk and is ready
 * for consumers — UI catalog / affordances. Does not mint a thread
 * and does not switch focus ({@see DeskSwitched} does).
 *
 * Log category: `switon.desk.created`
 */
#[EventLevel(Severity::DEBUG)]
class DeskCreated implements JsonSerializable, SenderAwareInterface
{
    public function __construct(
        /** Agent of the {@see \Switon\Desk\Tool\DeskCreateTool} run (thread identity = `thread()->id`). */
        public AgentInterface $sender,
        public string $deskId,
    ) {
    }

    public function getSender(): AgentInterface
    {
        return $this->sender;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return [
            'desk_id' => $this->deskId,
        ];
    }
}
