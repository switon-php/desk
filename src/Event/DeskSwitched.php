<?php

declare(strict_types=1);

namespace Switon\Desk\Event;

use JsonSerializable;
use Switon\Ai\AgentInterface;
use Switon\Core\SenderAwareInterface;
use Switon\Eventing\Attribute\EventLevel;
use Switon\Eventing\Severity;

/**
 * Host session desk changed via {@see \Switon\Desk\Tool\DeskSwitchTool}
 * (or UI that applies the same desk id).
 *
 * When the tool also lands the desk default profile, a {@see \Switon\Agency\Event\ProfileSwitched}
 * is dispatched separately.
 *
 * Log category: `switon.desk.switched`
 */
#[EventLevel(Severity::DEBUG)]
class DeskSwitched implements JsonSerializable, SenderAwareInterface
{
    public function __construct(
        public AgentInterface $sender,
        public string         $deskId,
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
            'thread_id' => $this->sender->threadId(),
            'desk' => $this->deskId,
            'agent' => $this->sender->profile()->id,
        ];
    }
}
