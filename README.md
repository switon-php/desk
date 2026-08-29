# Switon Desk Package

[![Desk CI](https://img.shields.io/github/actions/workflow/status/switon-php/desk/ci.yml?branch=main&label=Desk%20CI)](https://github.com/switon-php/desk/actions/workflows/ci.yml) [![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4)](https://www.php.net/)

Switch an ongoing conversation from a research desk to an editing desk without losing the thread. Each desk groups its profiles, prompt segments, skills, and search sites in one directory.

## Highlights

- Ship a desk as a Composer package or create one in your home directory.
- Select a host profile by ID or let the desk's profile order decide.
- Announce a new desk to the UI while keeping the current conversation in place.

## Installation

```bash
composer require switon/desk
```

## Quick Start

Install the example desk with `composer require switon/desk-investor`. From a profile with
`desk_switch` enabled, pass the following arguments to the tool.

```json
{"desk": "investor", "profile": "investor.chat"}
```

The current thread now uses `investor.chat`. Omit `profile` to use the Investor default, `investor.agent`.

## Documentation

- [Desk guide](docs/README.md) — create a personal desk by hand or [ask Studio](docs/README.md#studio) to build one.
- [Design rationale](docs/design.md) — why one directory owns each desk ID.
- [FAQ](docs/faq.md) — troubleshoot missing desks and rejected profiles.

## License

MIT.
