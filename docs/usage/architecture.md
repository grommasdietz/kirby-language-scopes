# Architecture

The Panel sends its language with every request. `LanguageScope` finds the page or file in the path of the request and replaces a language that it does not have with the main one. There is no Panel script.

`LanguageScope::of()` reads `languages` from the blueprint of the model. Without it, it goes up from a file to its page and from a page to its parents, until a blueprint sets the option. The search ends at the site and at users, whose files only follow their own blueprint.

| Request                            | Place                                                                     |
| ---------------------------------- | ------------------------------------------------------------------------- |
| Views, drawers, dialogs, dropdowns | The hooks `panel.route:before` and `panel.route:after`                    |
| API, such as saving                | The hook `route:before`, in the query or header                           |
| Button for the languages           | `LanguagesButton` and `LanguagesDropdownController`, which extend Kirby's |

---

Next: Continue with [Contributions](../contributions/index.md)
