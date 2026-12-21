# Usage

Narrows the languages of a page to some of those of the site, e.g. only German, or German and English on a site that also has French.

In Kirby, every page has all languages of the site. Leaving out its button for the languages is not enough: the page still opens in the language that the editor chose on another page, and Kirby then locks all fields with `translate: false`.

---

## Languages of a blueprint

Set `languages` in the blueprint of a page or file:

```yaml
# site/blueprints/pages/note.yml
title: Note
languages: default
```

| Value                       | The page has                                                 |
| --------------------------- | ------------------------------------------------------------ |
| `default`                   | Only the main language                                       |
| `en`, or a list of codes    | These languages, and always the main one                     |
| `kirby.option("my.option")` | What the query returns, one of the other values              |
| `"*"`                       | All languages of the site, also below a page with fewer      |
| No option                   | Those of the nearest page above it, or else all, as in Kirby |

A list has one code per line, as other lists in blueprints:

```yaml
languages:
  - de
  - en
```

`languages: [de, en]` is the same list in one line.

Languages that the site does not have are ignored, so a blueprint can be used on several sites.

### Subpages and files

A page or file without the option has the languages of the nearest page above it that sets them. Set it once on the page of a section, and its subpages and files follow:

```yaml
# site/blueprints/pages/journal.yml
title: Journal
languages: default
```

A subpage that sets the option replaces them, so it can have fewer or more languages than the page above it. `"*"` gives it all languages of the site again, and its own subpages follow it.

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

## Limitations

> [!IMPORTANT]
> Kirby has no option for the language of an API request. The plugin changes the request before Kirby reads it. Test it again after every Kirby update.

- The option is for pages and their files, not for the site and users
- Content in a language that a page no longer has is neither shown nor deleted
- Only the Panel and its API are affected. The website still has the page in all languages. Templates can use [`LanguageScope::of()`](#in-php)

---

Next: Read the [architecture](./architecture.md)
