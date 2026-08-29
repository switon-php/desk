<?php

declare(strict_types=1);

namespace Switon\Desk\Tool;

use Switon\Thread\ThreadsInterface;
use Switon\Desk\Event\DeskSwitched;
use Switon\Agency\Event\ProfileSwitched;
use Switon\Desk\DesksInterface;
use Switon\Agency\ProfilesInterface;
use Switon\Ai\AgentInterface;
use Switon\Ai\Exception\ToolInvalidArgumentException;
use Switon\Ai\Profile;
use Switon\Ai\ToolCall;
use Switon\Ai\ToolSchema;
use Switon\Core\Attribute\AiEntry;
use Switon\Core\Attribute\Autowired;
use Switon\Eventing\EventDispatcherInterface;
use Switon\Tooling\AbstractTool;

use function array_column;
use function in_array;
use function str_starts_with;
use function trim;
use function usort;

/**
 * Switch the current thread to a desk and a selectable host profile.
 *
 * Guidance: `desk_switch` defaults to the highest-order selectable host, breaking ties by ID.
 *
 * Road-signs:
 * - persisted desk selection: ThreadsInterface::saveState()
 * - active profile and prompt: AgentInterface::switchProfile()
 * - independent change events: DeskSwitched / ProfileSwitched
 */
#[AiEntry('desk-switch', 'switch-desk')]
class DeskSwitchTool extends AbstractTool
{
    #[Autowired] protected DesksInterface $desks;
    #[Autowired] protected ProfilesInterface $profiles;
    #[Autowired] protected ThreadsInterface $threads;
    #[Autowired] protected EventDispatcherInterface $eventDispatcher;

    public function schema(string $name): ?ToolSchema
    {
        return $this->schema ??= new ToolSchema(
            $this,
            description: 'Switch the session to another desk and its default agent.',
            properties: [
                'desk' => [
                    'type' => 'string',
                    'description' => 'Target desk id (e.g. coding, writer, general, investor, studio).',
                ],
                'profile' => [
                    'type' => 'string',
                    'description' => 'Optional host profile in the target desk; defaults to the first profile by order.',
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
        $deskId = $arguments['desk'];
        if ($deskId === '') {
            ToolInvalidArgumentException::raise('desk must be non-empty.', ['field' => 'desk']);
        }
        if (!$this->desks->has($deskId)) {
            ToolInvalidArgumentException::raise(
                'Desk "{desk}" is not configured.',
                ['field' => 'desk', 'desk' => $deskId],
            );
        }

        $agents = $this->agentsForDesk($deskId);
        $profileId = trim((string)($arguments['profile'] ?? ''));
        if ($profileId === '') {
            $profileId = $agents[0] ?? '';
        }
        if (
            $profileId === ''
            || !in_array($profileId, $agents, true)
            || !$this->profiles->has($profileId)
        ) {
            ToolInvalidArgumentException::raise(
                'Profile "{profile}" is not available in desk "{desk}".',
                ['field' => 'profile', 'profile' => $profileId, 'desk' => $deskId],
            );
        }

        $prevDesk = (string)($agent->thread()->state['deskId'] ?? '');
        $prevProfile = $agent->profile()->id;
        $deskChanged = $prevDesk !== $deskId;
        $profileChanged = $prevProfile !== $profileId;

        if (!$deskChanged && !$profileChanged) {
            return [
                'desk' => $deskId,
                'profile' => $profileId,
                'changed' => false,
            ];
        }

        if ($deskChanged) {
            $agent->thread()->state['deskId'] = $deskId;
            $this->threads->saveState($agent->thread());
        }

        if ($profileChanged) {
            $agent->switchProfile($this->profiles->get($profileId));
        } elseif ($deskChanged) {
            $agent->charter()->invalidate();
        }

        if ($deskChanged) {
            $this->eventDispatcher->dispatch(new DeskSwitched($agent, $deskId));
        }
        if ($profileChanged) {
            $prompt = $agent->charter()->prompt;
            $this->eventDispatcher->dispatch(new ProfileSwitched($agent, $prompt));
        }

        $result = [
            'desk' => $deskId,
            'profile' => $profileId,
            'changed' => true,
        ];
        $reason = (string)($arguments['reason'] ?? '');
        if ($reason !== '') {
            $result['reason'] = $reason;
        }

        return $result;
    }

    /**
     * Host profile ids for a desk: selectable profiles whose id starts with <code>{deskId}.</code>,
     * larger {@see Profile::$order} first then id — index 0 is the desk default host.
     *
     * @return list<string>
     */
    protected function agentsForDesk(string $deskId): array
    {
        $prefix = $deskId . '.';
        $agents = [];
        foreach ($this->profiles->all() as $profile) {
            if ($profile->selectable && str_starts_with($profile->id, $prefix)) {
                $agents[] = $profile;
            }
        }

        usort(
            $agents,
            static fn (Profile $a, Profile $b): int => ($b->order <=> $a->order) ?: ($a->id <=> $b->id),
        );

        return array_column($agents, 'id');
    }
}
