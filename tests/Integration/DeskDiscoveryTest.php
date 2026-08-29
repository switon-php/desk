<?php

declare(strict_types=1);

namespace Switon\Desk\Tests\Integration;

use Switon\Agency\ProfilesInterface;
use Switon\Agency\SegmentsInterface;
use Switon\Ai\AgentInterface;
use Switon\Ai\Exception\ToolInvalidArgumentException;
use Switon\Ai\Thread;
use Switon\Ai\ToolCall;
use Switon\ComposerExtra\ComposerExtraInterface;
use Switon\Core\Attribute\Autowired;
use Switon\Core\FilesystemInterface;
use Switon\Desk\DeskDiscovery;
use Switon\Desk\DesksInterface;
use Switon\Desk\Event\DeskCreated;
use Switon\Desk\Event\DeskSwitched;
use Switon\Desk\Tests\TestCase;
use Switon\Desk\Tool\DeskCreateTool;
use Switon\Search\SitesInterface;
use Switon\Skill\SkillsInterface;

final class DeskDiscoveryTest extends TestCase
{
    #[Autowired] protected FilesystemInterface $filesystem;
    #[Autowired] protected DesksInterface $desks;
    #[Autowired] protected ProfilesInterface $profiles;

    protected function tearDown(): void
    {
        $this->filesystem->rmdir('@runtime/desks');
        parent::tearDown();
    }

    public function testLoadPublishesEachResourceUnderTheDeskId(): void
    {
        $root = '@runtime/desks/example';
        $this->filesystem->write("$root/DESK.md", "---\nid: news\ndescription: Newsroom\n---\n");
        $this->filesystem->write("$root/agents/report.md", "---\nid: editor\n---\nEdit stories.");
        $this->filesystem->write("$root/agents/segments/style.md", "---\nid: style\n---\nUse plain language.");
        $this->filesystem->write("$root/skills/check/SKILL.md", "---\ndescription: Verify sources\n---\nCompare sources.");
        $this->filesystem->write("$root/sites/feed.yml", "description: Headlines\n");

        $desk = $this->desks->load($root);

        self::assertSame('news', $desk->id);
        self::assertSame('Edit stories.', trim($this->profiles->get('news.editor')->prompt));
        self::assertFalse($this->profiles->has('editor'));
        self::assertStringContainsString('news', $this->profiles->get('news.customize')->description);
        self::assertSame('Use plain language.', $this->container->get(SegmentsInterface::class)->get('news.style')->prompt);
        self::assertSame('Verify sources', $this->container->get(SkillsInterface::class)->get('news.check')->description);
        self::assertSame('Headlines', $this->container->get(SitesInterface::class)->get('news.feed')->description);
    }

    public function testCustomizePromptExposesAUsablePathForAliasedRoots(): void
    {
        $root = '@runtime/desks/news';
        $this->filesystem->write("$root/DESK.md", "---\nid: news\n---\n");

        $desk = $this->desks->load($root);

        $resolved = $this->filesystem->resolve($root);
        self::assertSame($resolved, $desk->path);
        $profile = $this->profiles->get('news.customize');
        self::assertStringContainsString("`$resolved`", $profile->prompt);
        self::assertContains('tool_list', $profile->tools);
        self::assertContains('desk_create', $profile->tools);
        self::assertContains('desk_switch', $profile->tools);
    }

    public function testReloadFromSameRootPublishesAnUpdatedProfile(): void
    {
        $root = '@runtime/desks/news';
        $this->filesystem->write("$root/DESK.md", "---\ndescription: Newsroom\n---\n");
        $this->filesystem->write("$root/agents/editor.md", "---\nid: editor\n---\nOriginal prompt.");
        $this->desks->load($root);
        $this->filesystem->write("$root/agents/editor.md", "---\nid: editor\n---\nRevised prompt.");

        $this->desks->load($root);

        self::assertSame('Revised prompt.', trim($this->profiles->get('news.editor')->prompt));
    }

    public function testEarlierRootsOwnTheirIdsWithoutMergingLaterProfiles(): void
    {
        foreach (['user', 'app', 'package'] as $source) {
            $root = "@runtime/desks/$source/news";
            $this->filesystem->write("$root/DESK.md", "---\ndescription: $source\n---\n");
            $this->filesystem->write("$root/agents/$source.md", "---\nid: $source\n---\n");
        }
        $this->filesystem->write('@runtime/desks/app/books/DESK.md', "---\ndescription: app\n---\n");
        $this->filesystem->write('@runtime/desks/package/books/DESK.md', "---\ndescription: package\n---\n");
        $this->filesystem->write('@runtime/desks/package/lab/DESK.md', "---\ndescription: package\n---\n");

        $this->discovery()->discover();

        self::assertSame('user', $this->desks->get('news')->description);
        self::assertTrue($this->profiles->has('news.user'));
        self::assertFalse($this->profiles->has('news.app'));
        self::assertFalse($this->profiles->has('news.package'));
        self::assertSame('app', $this->desks->get('books')->description);
        self::assertSame('package', $this->desks->get('lab')->description);
    }

    public function testCreateDiscoversNewDirectoryAndNotifiesWithoutSwitching(): void
    {
        $tool = $this->make(DeskCreateTool::class, ['deskDiscovery' => $this->discovery()]);
        $agent = $this->createMock(AgentInterface::class);
        $thread = new Thread('session', state: ['deskId' => 'old']);
        $agent->method('thread')->willReturn($thread);
        $agent->expects(self::never())->method('switchProfile');
        $this->filesystem->write('@runtime/desks/user/news/DESK.md', "---\ndescription: Newsroom\n---\n");

        $tool->call($agent, new ToolCall(name: 'desk_create'), ['desk' => 'news']);

        self::assertTrue($this->desks->has('news'));
        self::assertSame('old', $thread->state['deskId']);
        self::assertSame(['news'], array_column($this->events->getEventsByClass(DeskCreated::class), 'deskId'));
        self::assertFalse($this->events->hasDispatched(DeskSwitched::class));
    }

    public function testCreateRejectsDirectoryWithoutMarker(): void
    {
        $this->filesystem->mkdir('@runtime/desks/user/news');
        $tool = $this->make(DeskCreateTool::class, ['deskDiscovery' => $this->discovery()]);

        $this->expectException(ToolInvalidArgumentException::class);
        $tool->call($this->createStub(AgentInterface::class), new ToolCall(name: 'desk_create'), ['desk' => 'news']);
    }

    private function discovery(): DeskDiscovery
    {
        $extra = $this->createStub(ComposerExtraInterface::class);
        $extra->method('collect')->willReturnMap([['switon.desks', ['@runtime/desks/package/*']]]);

        return $this->make(DeskDiscovery::class, [
            'paths' => ['@runtime/desks/user/*', '@runtime/desks/app/*'],
            'composerExtra' => $extra,
        ]);
    }
}
