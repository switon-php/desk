# Desk FAQ {#desk-faq}

## Tools {#tools}

### What is the difference between `desk_create` and `desk_switch`? {#create-vs-switch}

Use `desk_create` after writing the files to refresh discovery and notify listeners.
Use `desk_switch` to move the current conversation to a loaded desk. See [tool effects](README.md#tools).

### Which profile does `desk_switch` select? {#default-host}

Among selectable profiles whose IDs start with `{deskId}.`, the highest `order` wins.
Ties go to the lowest ID. Pass the full `profile` ID to override the default.

### Why did the tool reject my profile? {#profile-rejected}

Check the desk prefix and the profile's `selectable` flag. With `switon/desk-studio` installed,
use `studio.skills` for the `studio` desk. Both `skills` and `investor.chat` fail that prefix check.

### Will switching desks clear the conversation? {#history}

The current thread keeps its history. Start a separate thread if the next role should
work without the previous conversation.

### Why can the customizer find a tool that my new host cannot call? {#tool-access}

`tool_list` describes registered tools. Check the new host's `tools` and `segments`.
For example, the shared `site` segment grants `site_list` and `site_search`. Add
`web_fetch` separately if the host also needs to read original articles.

### Why did `desk_create` reject the ID? {#create-rejected}

Check that the requested ID matches the frontmatter in `DESK.md` under a [discovery root](README.md#discovery).
If `id` is omitted, Switon uses the directory name. Directories starting with `_` are skipped in wildcard scans.

## Directories {#directories}

### How do I add a desk of my own? {#add-a-desk}

Put `DESK.md` and a host profile under `~/.switon/desks/{id}/`.
The [local desk example](README.md#desk-directory) shows both files and the two tool calls.

### What happens when two directories use the same ID? {#same-id}

The first directory keeps the ID. A personal copy must include every packaged resource you want to keep.
[Repeating discovery](design.md#trade-off) reloads the owning path and skips competing paths.

### Why is my profile called `editor.editor.review`? {#double-prefix}

Use `id: review` in the profile file. The loader supplies `editor.` once.
Use `editor.review` when [selecting the host](README.md#resource-ids).

### Why do I still see old resources after editing a desk? {#reload}

Rediscovery republishes files from the owning directory. It does not remove earlier
catalog entries for deleted or renamed files. Rebuild the catalogs to clear those
entries or to pick up a new directory with higher priority. An active agent also keeps
its current profile until it loads a fresh one.
