# Kirby Language Scopes

Sets the languages that a page can be edited in, e.g. only German, or German and English on a site that also has French.

Kirby gives every page all languages of the site. Without its button for the languages, a page still follows the language that the editor chose on another page, and Kirby then locks all fields with `translate: false`.

## Requirements

- Kirby 6.0.1 or later, below 7. Checked against Kirby 6.0.2
- PHP 8.3 or later

## Installation

The repository is private for now. Add it to the `composer.json` of the site and require the plugin:

```bash
composer config repositories.kirby-language-scopes vcs https://github.com/grommasdietz/kirby-language-scopes
composer require grommasdietz/kirby-language-scopes:dev-main
```

---

## Usage

Set `languages` in the blueprint of a page or file:

```yaml
# site/blueprints/pages/note.yml
title: Note
languages: default
```

| Value                       | The page has                                    |
| --------------------------- | ----------------------------------------------- |
| `default`                   | Only the main language                          |
| `en`, or a list: `[de, en]` | These languages, and always the main one        |
| `kirby.option("my.option")` | What the query returns, one of the other values |
| `"*"`, or no option         | All languages of the site, as in Kirby          |

A file has the languages of its page, unless its own blueprint sets them. Languages that the site does not have are ignored, so a blueprint can be used on several sites.

The option sets the languages of the page. Within these, `translate: false` still sets which fields can be translated.

The content does not change. With `default`, a page has one file for the main language, such as `note.de.txt`. To add a language later, only change the option.

---

## Behavior

- If the Panel shows a language that the page does not have, the page opens in the main one. This applies to views, drawers, dialogs and saving
- The Panel keeps the language of the editor. On the next page with this language, it goes on as before
- The button for the languages only offers those of the page. With one language, it is gone. To hide it in any case, leave `languages` out of the `buttons` of the blueprint
- Dialogs for new pages always use the main language, on all pages. Kirby stores a new page in it anyway, but would lock the fields with `translate: false`
- On a site without languages or with only one, nothing changes

---

## In PHP

```php
use GrommasDietz\LanguageScopes\LanguageScope;

LanguageScope::of($page); // such as ['de', 'en'], null for all languages
```

---

## How it works

The Panel sends its language with every request. `LanguageScope` finds the page or file in the path of the request and replaces a language that it does not have with the main one. There is no Panel script.

| Request                            | Place                                                                     |
| ---------------------------------- | ------------------------------------------------------------------------- |
| Views, drawers, dialogs, dropdowns | The hooks `panel.route:before` and `panel.route:after`                    |
| API, such as saving                | The hook `route:before`, in the query or header                           |
| Button for the languages           | `LanguagesButton` and `LanguagesDropdownController`, which extend Kirby's |

---

## Tests

`composer test:checks` runs [tests/scopes.php](tests/scopes.php), which is part of `composer verify`. It creates a temporary site with three languages and checks the values of the option, the views, the button, saving, the stored files and new pages.

---

## Limitations

> [!IMPORTANT]
> Kirby has no option for the language of an API request. The plugin changes the request before Kirby reads it. Test it again after every Kirby update.

- The option is for pages and their files, not for the site and users
- Subpages do not inherit it. Set it in their blueprints, e.g. with a shared mixin
- Content in a language that a page no longer has is neither shown nor deleted
- Only the Panel and its API are affected. The website still has the page in all languages. Templates can use [`LanguageScope::of()`](#in-php)

## License

[GD Commercial Plugin License](LICENSE.md) © 2026 Grommas Dietz
