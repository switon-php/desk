<?php

declare(strict_types=1);

namespace Switon\Desk\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use Switon\Agency\Event\ProfileSwitched;
use Switon\Agency\ProfilesInterface;
use Switon\Ai\AgentInterface;
use Switon\Ai\Charter;
use Switon\Ai\Exception\ToolInvalidArgumentException;
use Switon\Ai\Profile;
use Switon\Ai\Thread;
use Switon\Ai\ToolCall;
use Switon\Desk\DesksInterface;
use Switon\Desk\Event\DeskSwitched;
use Switon\Desk\Tests\TestCase;
use Switon\Desk\Tool\DeskSwitchTool;
use Switon\Thread\ThreadsInterface;

final class DeskSwitchToolTest extends TestCase
{
    public function testDefaultHostUsesDescendingOrderThenAscendingIdAmongSelectableHosts(): void
    {
        $thread = new Thread('session', state: ['deskId' => 'old', 'title' => 'Notes']);
        $agent = $this->createMock(AgentInterface::class);
        $agent->method('thread')->willReturn($thread);
        $agent->method('profile')->willReturn(new Profile('old.chat'));
        $agent->method('charter')->willReturn(new Charter(prompt: 'Edit the news.'));
        $agent->expects(self::once())->method('switchProfile')->with(
            self::callback(static fn (Profile $profile): bool => $profile->id === 'news.editor'),
        );
        $threads = $this->createMock(ThreadsInterface::class);
        $threads->expects(self::once())->method('saveState')->with(
            self::callback(static fn (Thread $saved): bool => $saved->state === ['deskId' => 'news', 'title' => 'Notes']),
        );

        $result = $this->tool($threads)->call($agent, new ToolCall(name: 'desk_switch'), ['desk' => 'news']);

        self::assertSame(['desk' => 'news', 'profile' => 'news.editor', 'changed' => true], $result);
        self::assertSame(['news'], array_column($this->events->getEventsByClass(DeskSwitched::class), 'deskId'));
        self::assertSame(['Edit the news.'], array_column($this->events->getEventsByClass(ProfileSwitched::class), 'prompt'));
    }

    public function testExplicitHostOnCurrentDeskOnlySwitchesProfile(): void
    {
        $agent = $this->createMock(AgentInterface::class);
        $agent->method('thread')->willReturn(new Thread('session', state: ['deskId' => 'news']));
        $agent->method('profile')->willReturn(new Profile('news.editor'));
        $agent->method('charter')->willReturn(new Charter());
        $agent->expects(self::once())->method('switchProfile')->with(
            self::callback(static fn (Profile $profile): bool => $profile->id === 'news.chat'),
        );
        $threads = $this->createMock(ThreadsInterface::class);
        $threads->expects(self::never())->method('saveState');

        $this->tool($threads)->call($agent, new ToolCall(name: 'desk_switch'), ['desk' => 'news', 'profile' => 'news.chat']);

        self::assertFalse($this->events->hasDispatched(DeskSwitched::class));
        self::assertTrue($this->events->hasDispatched(ProfileSwitched::class));
    }

    public function testDeskChangeWithSameHostInvalidatesCharterAndRepeatIsANoOp(): void
    {
        $thread = new Thread('session');
        $charter = new Charter();
        $agent = $this->createMock(AgentInterface::class);
        $agent->method('thread')->willReturn($thread);
        $agent->method('profile')->willReturn(new Profile('news.editor'));
        $agent->method('charter')->willReturn($charter);
        $agent->expects(self::never())->method('switchProfile');
        $threads = $this->createMock(ThreadsInterface::class);
        $threads->expects(self::once())->method('saveState');
        $tool = $this->tool($threads);

        $first = $tool->call($agent, new ToolCall(name: 'desk_switch'), ['desk' => 'news']);
        $repeat = $tool->call($agent, new ToolCall(name: 'desk_switch'), ['desk' => 'news']);

        self::assertTrue($first['changed']);
        self::assertFalse($repeat['changed']);
        self::assertTrue($charter->invalidated());
        self::assertCount(1, $this->events->getEventsByClass(DeskSwitched::class));
        self::assertFalse($this->events->hasDispatched(ProfileSwitched::class));
    }

    /** @return array<string, array{string, string}> */
    public static function unavailableTargets(): array
    {
        return [
            'unknown desk' => ['other', 'other.chat'],
            'non-selectable host' => ['news', 'news.internal'],
            'similar desk prefix' => ['news', 'newsletter.chat'],
        ];
    }

    #[DataProvider('unavailableTargets')]
    public function testUnavailableTargetIsRejectedBeforeSwitching(string $desk, string $profile): void
    {
        $agent = $this->createMock(AgentInterface::class);
        $agent->expects(self::never())->method('switchProfile');
        $threads = $this->createMock(ThreadsInterface::class);
        $threads->expects(self::never())->method('saveState');

        $this->expectException(ToolInvalidArgumentException::class);
        $this->tool($threads)->call($agent, new ToolCall(name: 'desk_switch'), compact('desk', 'profile'));
    }

    private function tool(ThreadsInterface $threads): DeskSwitchTool
    {
        $desks = $this->createStub(DesksInterface::class);
        $desks->method('has')->willReturnCallback(static fn (string $id): bool => $id === 'news');
        $profiles = $this->container->get(ProfilesInterface::class);
        $profiles->set(new Profile('newsletter.chat', order: 100));
        $profiles->set(new Profile('news.internal', selectable: false, order: 100));
        $profiles->set(new Profile('news.chat', order: 10));
        $profiles->set(new Profile('news.writer', order: 20));
        $profiles->set(new Profile('news.editor', order: 20));

        return $this->make(DeskSwitchTool::class, ['desks' => $desks, 'threads' => $threads]);
    }
}
