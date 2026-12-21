<?php

namespace GrommasDietz\LanguageScopes;

use Kirby\Cms\App;
use Kirby\Cms\File;
use Kirby\Cms\ModelWithContent;
use Kirby\Cms\Page;
use Kirby\Toolkit\Str;

/**
 * The languages that a page or file can be edited in
 *
 * The blueprint sets them with `languages`. The Panel names its language
 * with every request. If the page does not have that one, Kirby answers in
 * the main language instead. The Panel does not notice, so it goes on in
 * the language of the editor on all other pages.
 */
final class LanguageScope
{
    /**
     * Language of the Panel while a request is answered in the main one
     */
    private static string|null $chosen = null;

    /**
     * Codes of the languages, always with the main one first.
     * Null if the model has all languages of the site.
     *
     * @return non-empty-list<string>|null
     */
    public static function of(ModelWithContent $model): array|null
    {
        $kirby = $model->kirby();
        $main  = $kirby->multilang() === true ? $kirby->defaultLanguage()?->code() : null;
        $scope = self::inherited($model);

        if ($main === null || $scope === [] || in_array('*', $scope, true) === true) {
            return null;
        }

        return [$main, ...array_values(array_diff(array_intersect($kirby->languages()->codes(), $scope), [$main]))];
    }

    /**
     * The API reads the language from the query of the request first, then
     * from its header. It has no hook between this and its routes, so the
     * language is replaced where the request names it. Nothing may be added
     * to the query: Kirby would save it as the field `language`.
     */
    public static function adjustApi(App $kirby, string $path): void
    {
        $api = $kirby->option('api.slug', 'api') . '/';

        if (str_starts_with($path, $api) === false) {
            return;
        }

        $request = $kirby->request();
        $query   = $request->query()->get('language');
        $main    = self::replacement(
            $kirby,
            Str::after($path, $api),
            $query ?? $request->header('x-language')
        );

        if ($main === null) {
            return;
        }

        if ($query !== null) {
            (function () use ($main): void {
                $this->data['language'] = $main;
            })->call($request->query());

            return;
        }

        (function () use ($main): void {
            foreach (['HTTP_X_LANGUAGE', 'REDIRECT_HTTP_X_LANGUAGE'] as $key) {
                if (isset($this->info[$key]) === true) {
                    $this->info[$key] = $main;
                }
            }
        })->call($kirby->environment());
    }

    /**
     * Switches to the main language for a view, drawer, dialog
     * or dropdown of the Panel
     */
    public static function enter(App $kirby, string $path): void
    {
        $chosen       = $kirby->language()?->code();
        $main         = self::replacement($kirby, $path, $chosen);
        self::$chosen = null;

        if ($main !== null) {
            self::$chosen = $chosen;
            $kirby->setCurrentLanguage($main);
        }
    }

    /**
     * The content is ready by now. What follows is the state of the Panel,
     * which keeps the language of the editor.
     */
    public static function leave(App $kirby): void
    {
        if (self::$chosen !== null) {
            $kirby->setCurrentLanguage(self::$chosen);
            self::$chosen = null;
        }
    }

    /**
     * Kirby stores the content of every new page in the main language. In
     * another one, its dialog would lock the fields that are not translatable.
     */
    private static function createsModel(string $path): bool
    {
        return preg_match('#^dialogs/(?:.+/)?create$#', $path) === 1;
    }

    /**
     * The definition of the model, or else that of its page and the pages
     * above it. The nearest one wins, so a subpage can narrow or widen
     * the languages of the pages above it.
     *
     * @return list<string>
     */
    private static function inherited(ModelWithContent $model): array
    {
        $scope  = self::definition($model);
        $parent = $model instanceof File || $model instanceof Page ? $model->parent() : null;

        return $scope === [] && $parent instanceof Page ? self::inherited($parent) : $scope;
    }

    /**
     * `languages` of the blueprint: one code or a list, `default`
     * or `*`, or a query that returns one of these
     *
     * @return list<string>
     */
    private static function definition(ModelWithContent $model): array
    {
        $languages = $model->blueprint()->languages();

        if (is_string($languages) === true && preg_match('/^(\*|[\w-]+)$/', $languages) !== 1) {
            $languages = $model->query($languages);
        }

        return array_values(array_filter(is_array($languages) === true ? $languages : [$languages], is_string(...)));
    }

    /**
     * The page or file in a path, such as `pages/notes+one/files/a.jpg`,
     * also behind the name of an area or `dialogs`
     */
    private static function model(App $kirby, string $path): Page|File|null
    {
        if (preg_match('#(?:^|/)pages/([^/]+)(?:/files/([^/]+))?#', $path, $match) !== 1) {
            return null;
        }

        // Kirby encodes the slashes of an ID like this
        $page = $kirby->page(str_replace(['+', ' '], '/', rawurldecode($match[1])));
        $name = $match[2] ?? null;

        return $name !== null ? $page?->file(rawurldecode($name)) ?? $page : $page;
    }

    /**
     * Code of the main language if a request must not use the given one
     */
    private static function replacement(App $kirby, string $path, mixed $code): string|null
    {
        $main = $kirby->defaultLanguage()?->code();

        if ($main === null || is_string($code) === false || $code === '' || $code === $main) {
            return null;
        }

        if (self::createsModel($path) === true) {
            return $main;
        }

        $model = self::model($kirby, $path);
        $scope = $model !== null ? self::of($model) : null;

        return $scope !== null && in_array($code, $scope, true) === false ? $main : null;
    }
}
