# Kirby Language Scopes

Narrow the languages of a page on a multi-language [Kirby CMS](https://getkirby.com) site. Its blueprint picks them from the languages of the site, and the Panel edits the page, its subpages and files only in these.

## Requirements

- Kirby 6.0.1 or later in the Kirby 6 series
- PHP 8.3+

## Installation

```bash
composer require grommasdietz/kirby-language-scopes
```

> [!TIP]
> For a manual install, download the **Source code (zip)** archive of a GitHub release and copy it to `site/plugins/kirby-language-scopes`.

## Quickstart

Add `languages` to a page blueprint:

```yaml
# site/blueprints/pages/note.yml
title: Note
languages:
  - de
  - en
```

On a site with German, English and French, a note then has no French. The Panel opens it in one of its languages, and the language button offers no other. Its subpages and files follow, unless their own blueprint sets `languages`. `languages: default` keeps only the main language, see [usage](docs/usage/index.md).

### Documentation

- [Usage](docs/usage/index.md): The `languages` option, subpages, the Panel and PHP
- [Architecture](docs/usage/architecture.md): How the plugin builds on Kirby

All guides, including [contributions](docs/contributions/index.md) and [maintenance](docs/maintenance/index.md), are listed in the [documentation](docs/index.md).

---

## Project information

- [Changelog](CHANGELOG.md)
- [Security policy and reporting](SECURITY.md)
- [Contributing](CONTRIBUTING.md)

---

## License

[MIT](LICENSE.md) © 2026 Grommas Dietz
