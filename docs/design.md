# Design Rationale {#design-rationale}

A desk groups resources for a domain. A profile chooses the agent's role within that domain.
Keeping those choices separate lets a conversation move from research to editing on the same thread.

## See also {#see-also}

- [Desk guide](README.md) — create a desk and switch the current thread
- [FAQ](faq.md#desk-faq) — resolve discovery and profile selection problems

---

## Core Problem {#core-problem}

Two packages can each ship a profile called `chat`. A user may also want to customize one package
without editing files that Composer will replace. Which profile should the application load?

## Primary Goal {#primary-goal}

Give each desk a stable prefix and one owning directory. Profiles, segments, skills, and sites
use their existing catalogs. The prefix distinguishes resources such as `investor.chat` and
`studio.skills` within those catalogs. Access to tools still depends on the active profile.

## Core Choice {#core-choice}

### Why keep the desk and the profile separate? {#desk-and-profile}

An investor might start with a quick question in `investor.chat` and then ask
`investor.agent` to compare several filings. Both roles draw on the same research sites.
A host change can alter the instructions and available tools while the domain stays the same.

### Why share catalogs? {#shared-catalogs}

A desk can supply a writing style for its own profiles while reusing shared instructions
for everything else. Agency resolves a bare segment reference against the desk first,
then the shared catalog. This lets a package specialize one part of a prompt without
copying the rest. A prefix identifies the resource's origin. It provides no access control.

### Why separate discovery from switching? {#discovery-and-switching}

A user may want to finish a conversation in Studio before trying the desk it just created.
`desk_create` gives the UI a chance to offer the new desk. Only a separate `desk_switch`
changes the active desk. The existing thread keeps the user's instructions and earlier
answers available to the next host. Applications that need a clean history can start
another thread instead.

## Trade-Off {#trade-off}

A personal copy can replace a packaged desk at startup. It also takes responsibility for every
resource in that desk. This prevents a package update from silently adding profiles to a user's
customized directory.

Once a directory owns the ID, discovery can load that same path again. To replace an already
loaded package directory with a new personal copy, start with a fresh catalog so the
[discovery order](README.md#discovery) applies again.

## Deliberate Simplicity {#deliberate-simplicity}

A desk has no separate list of hosts to keep in sync with its files. The profile prefix,
`selectable` flag and [selection order](faq.md#default-host) determine who can answer.
The application decides how to present those choices and when to offer a switch.
