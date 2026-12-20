# Kirby Language Scopes

Set the languages that a page can be edited in, by its blueprint, on a multi-language [Kirby CMS](https://getkirby.com) site. Kirby gives every page all languages of the site.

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
languages: default
```

The page then only has the main language. The Panel opens it in that language, and the language button offers no other. A list such as `[de, en]` allows more, see [usage](docs/usage/index.md).

### Documentation

- [Usage](docs/usage/index.md): The `languages` option, the Panel and PHP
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
