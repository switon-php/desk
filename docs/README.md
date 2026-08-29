# Desk Package {#desk-package}

Use a desk to move a conversation between domains while keeping the same thread.
Switon discovers each desk and registers its resources under a shared ID prefix.
Your application chooses which profiles may switch desks and how the UI presents them.

**Key features:**

- Package profiles, prompt segments, skills, and search sites together.
- Give a personal desk precedence over an application or package desk.
- Announce a new desk independently of switching the active conversation.

## Concept map {#concept-map}

| Term | What it determines |
| --- | --- |
| Desk | Which directory supplies the resources for a domain. |
| Profile | Which role answers, with which instructions and tools. A selectable profile can serve as a desk's host. |
| Segment | Which instructions and tool grants several profiles share. |
| Skill | A reusable workflow an agent can load for a particular task. |
| Site | A named source the agent can query with `site_search`. |
| Thread | The conversation history and state carried across switches. |

## Installation {#installation}

Requires PHP 8.3 or later.

```bash
composer require switon/desk
```

The package registers `desk_switch` and `desk_create`. Add the tools you need to the calling
profile's `tools` list. A profile that includes the shared `desk-switch` segment already gets `desk_switch`.

## Quick Start {#quick-start}

For a ready-made research desk, run `composer require switon/desk-investor` and start the application.
From a different desk, call `desk_switch` with the following JSON arguments.

```json
{"desk": "investor", "profile": "investor.chat"}
```

The tool returns `{"desk":"investor","profile":"investor.chat","changed":true}`.
Omit `profile` to select the package's default host, `investor.agent`.

## Core Concepts {#core-concepts}

### How do I create a local desk? {#desk-directory}

For a personal editing desk, save this Markdown file as `~/.switon/desks/editor/DESK.md`.

```markdown
---
id: editor
description: Review and revise drafts.
---
```

Add a host profile in `~/.switon/desks/editor/agents/review.md`.

```markdown
---
id: review
description: Review a draft for clarity.
tools:
  - desk_switch
---
Identify the main claim and suggest one concrete edit.
```

These two files are enough. From a profile with both tools, call `desk_create` with
`{"desk":"editor"}` to announce the new desk, then `desk_switch` with the same arguments.
The selected host is `editor.review`.

### How can Studio build a desk for me? {#studio}

Run `composer require switon/desk-studio`, then switch to `studio`. Try this request with
the default host, `studio.skills`.

> Create a read-only industry news desk that lists configured sites, searches them and reads the original articles. Switch to it when ready.

Studio routes desk creation to `studio.customize`. The host needs write access to the personal
desks directory. Each desk gets its own `{deskId}.customize` profile, so reserve the local ID
`customize` for that role. It can use `tool_list` to check registered capabilities before
assigning tools to the new profile. The new host gets its own [tool selection](faq.md#tool-access).

### How are resource IDs formed? {#resource-ids}

The editing desk can grow one resource at a time. The last three files below are optional.

```text
editor/
├── DESK.md
├── agents/
│   ├── review.md
│   └── segments/style.md
├── skills/proofread/SKILL.md
└── sites/journal.yml
```

Use local IDs in resource definitions. For the example above, Switon registers
`editor.review`, `editor.style`, `editor.proofread` and `editor.journal` in their respective
catalogs. In the profile, `segments: [style]` selects `editor.style` when present and falls
back to the shared `style` segment otherwise. Use the full ID when calling a tool such as
`site_search` with a desk site.

### Which directory supplies the resources? {#discovery}

At boot, Switon checks `~/.switon/desks/*`, then `@resources/desks/*`, then the paths in
`extra.switon.desks` from Composer. The first directory to claim an ID supplies the entire desk.
A package can point directly to the directory containing `DESK.md` or use a trailing `/*` to scan
one level of subdirectories.

If you copy a shipped desk into your personal directory, include every resource you want
to keep. See [directory ownership](design.md#trade-off) before replacing an installed desk.

### What changes on the current thread? {#tools}

Both tools require `desk` and accept an optional `reason`.

| Tool | Effect |
| --- | --- |
| `desk_create` | Runs discovery and emits `Switon\Desk\Event\DeskCreated` if the ID is loaded. The caller writes the files first. |
| `desk_switch` | Selects a [host profile](faq.md#default-host) on the current thread. A desk change saves `deskId` in thread state and emits `Switon\Desk\Event\DeskSwitched`. |

A profile change emits `Switon\Agency\Event\ProfileSwitched` separately. When both selections
already match, `desk_switch` returns `changed: false` and emits neither switch event.

## Next {#next}

- [FAQ](faq.md#desk-faq) — check discovery, host selection, and duplicate IDs.
- [Design rationale](design.md#design-rationale) — understand directory ownership and thread state.
- [Agency](https://github.com/switon-php/agency/blob/main/docs/README.md#profiles) — define roles and compose prompts.
- [Skill](https://github.com/switon-php/skill/blob/main/docs/README.md#profile) — select workflows for a profile.
- [Search](https://github.com/switon-php/search/blob/main/docs/README.md#site-file) — describe a searchable site.
- [Tooling](https://github.com/switon-php/tooling/blob/main/docs/README.md#catalog) — discover tools and control access.
