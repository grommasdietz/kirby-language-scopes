<?php

use GrommasDietz\LanguageScopes\LanguageScope;
use Kirby\Cms\App;
use Kirby\Filesystem\Dir;

// Runs the plugin with the plugins it is installed with for development
require dirname(__DIR__) . '/vendor/autoload.php';
$plugins = require __DIR__ . '/Support/plugins.php';
$root = sys_get_temp_dir() . '/language-scopes-' . bin2hex(random_bytes(6));

$check = static function (bool $condition, string $message): void {
    if ($condition === false) {
        throw new RuntimeException($message);
    }
};

$text  = static fn (bool $translate): array => ['type' => 'text', 'translate' => $translate];

// A fresh app for each request. The Panel names its language in the header.
$boot = static function (array $request = [], string $language = 'en', bool $multilang = true) use ($plugins, $root, $text): App {
    $_SERVER['HTTP_X_LANGUAGE'] = $language;
    $_SERVER['HTTP_X_PANEL']    = 'true';
    $_COOKIE                    = [];

    $app = new App([
        'roots' => ['index' => $root, 'plugins' => $plugins, 'runtime' => $root . '/runtime'],
        // the API does not accept impersonated users
        'api' => ['authentication' => fn (): bool => true],
        'blueprints' => [
            'pages/record' => [
                'languages' => 'default',
                'create'    => ['title' => '{{ page.name }}', 'slug' => '{{ page.name }}', 'fields' => ['name']],
                // `language` is also what Kirby calls the language of a request
                'fields'    => ['name' => $text(false), 'language' => $text(true)],
            ],
            'pages/pair'   => ['languages' => ['en', 'de', 'it'], 'fields' => ['name' => $text(true)]],
            'pages/query'  => ['languages' => 'kirby.option("scope")'],
            'pages/whole'  => ['fields' => ['name' => $text(false), 'text' => $text(true)]],
            'pages/all'    => ['languages' => '*'],
            'files/scan'   => ['fields' => ['note' => $text(true)]],
            'files/photo'  => ['languages' => '*', 'fields' => ['alt' => $text(true)]],
        ],
        'languages' => $multilang === true ? [
            ['code' => 'de', 'name' => 'Deutsch', 'default' => true],
            ['code' => 'en', 'name' => 'English'],
            ['code' => 'fr', 'name' => 'Français'],
        ] : [],
        'options' => ['languages' => $multilang, 'scope' => ['en']],
        'request' => $request,
        'users'   => [['id' => 'admin', 'email' => 'admin@example.test', 'role' => 'admin']],
    ]);
    $app->impersonate('admin@example.test');

    return $app;
};

/** A view, drawer or dialog of the Panel */
$panel = static function (string $path, array $query = [], array|null $body = null, string $language = 'en') use ($boot): array {
    $app      = $boot(['method' => $body === null ? 'GET' : 'POST', 'query' => $query, 'body' => $body ?? []], $language);
    $response = $app->panel()->router()->call($path);
    $chosen   = $app->session()->get('panel.language');

    // written now, as the folder is gone at the end
    $app->session()->commit();

    return [
        ...json_decode((string)$response?->body(), true, 512, JSON_THROW_ON_ERROR),
        'current' => [$app->language()?->code(), $chosen],
    ];
};

/** Saves the form of a page or file through the API */
$save = static function (string $path, array $values, array $query = [], string $language = 'en') use ($boot): void {
    $app = $boot(['method' => 'POST', 'query' => $query, 'body' => $values], $language);

    foreach (['save', 'publish'] as $action) {
        $response = $app->call('api/' . $path . '/changes/' . $action, 'POST');

        if ($response->code() !== 200) {
            throw new RuntimeException('Saving ' . $path . ' failed: ' . $response->body());
        }
    }

    $app->session()->commit();
};

/** The first value with the given name, anywhere in a response */
$find = static function (array $data, string $key) use (&$find): mixed {
    foreach ($data as $name => $value) {
        $found = $name === $key ? $value : (is_array($value) === true ? $find($value, $key) : null);

        if ($found !== null) {
            return $found;
        }
    }

    return null;
};

$locked  = static fn (array $response, string $field): bool => $find($find($response, 'tab') ?? $response, 'fields')[$field]['disabled'];
$hasButton = static fn (array $response): bool => in_array('k-languages-dropdown', array_column($find($response, 'buttons'), 'component'), true);
$files   = static fn (string $slug): array => array_map('basename', glob($root . '/content/_drafts/' . $slug . '/*.txt') ?: []);

try {
    $site = $boot(language: 'de')->site();

    foreach (['record', 'pair', 'query', 'whole'] as $name) {
        $site->createChild(['slug' => $name, 'template' => $name, 'content' => ['title' => $name, 'name' => 'Old']]);
    }

    foreach (['scan', 'photo'] as $name) {
        file_put_contents($root . '/' . $name . '.csv', 'a,b');
        $site->findPageOrDraft('record')->createFile(['source' => $root . '/' . $name . '.csv', 'filename' => $name . '.csv', 'template' => $name]);
    }

    // subpages of `record`, which only has the main language
    $record = $site->findPageOrDraft('record');
    $child  = $record->createChild(['slug' => 'child', 'template' => 'whole', 'content' => ['title' => 'child']]);
    $child->createChild(['slug' => 'grandchild', 'template' => 'whole', 'content' => ['title' => 'grandchild']]);
    $child->createFile(['source' => $root . '/scan.csv', 'filename' => 'scan.csv', 'template' => 'scan']);
    $record->createChild(['slug' => 'wider', 'template' => 'pair', 'content' => ['title' => 'wider']]);
    $record->createChild(['slug' => 'every', 'template' => 'all', 'content' => ['title' => 'every']]);

    // ## Scope
    $app   = $boot();
    $scope = static fn (string $page): array|null => LanguageScope::of($app->page($page));
    $check($scope('record') === ['de'], '`default` must stand for the main language');
    $check($scope('pair') === ['de', 'en'], 'A list must keep the languages that the site has, the main one first');
    $check($scope('query') === ['de', 'en'], 'A query must return the languages, the main one always belongs to them');
    $check($scope('whole') === null && LanguageScope::of($app->site()) === null, 'Without the option, a page must have all languages');
    $check(LanguageScope::of($app->page('record')->file('scan.csv')) === ['de'], 'A file must have the languages of its page');
    $check(LanguageScope::of($app->page('record')->file('photo.csv')) === null, 'The blueprint of a file must come first');
    $check($scope('record/child') === ['de'] && $scope('record/child/grandchild') === ['de'], 'A subpage without the option must have the languages of the nearest page above it');
    $check($scope('record/wider') === ['de', 'en'], 'A subpage with the option must be able to widen the languages');
    $check($scope('record/every') === null, '`*` must give a subpage all languages again');
    $check(LanguageScope::of($app->page('record/child')->file('scan.csv')) === ['de'], 'A file must take the languages of the pages above its page');
    $check(LanguageScope::of($boot(multilang: false)->page('record')) === null, 'A site without languages must not change');

    // ## Panel
    $record = $panel('pages/record');
    $whole  = $panel('pages/whole');
    $check($locked($record, 'name') === false, 'The fields must not be locked in another language');
    $check($locked($whole, 'name') === true && $locked($whole, 'text') === false, 'Other pages must stay in the language of the editor');
    $check($hasButton($record) === false && $hasButton($whole) === true, 'Only a page with several languages must have the button for them');
    $check($record['language']['code'] === 'en' && $record['current'] === ['en', 'en'], 'The Panel must stay in the language of the editor');

    $pair = static fn (string $language): string|null => array_column($find($panel('pages/pair', language: $language), 'buttons'), 'props', 'component')['k-languages-dropdown']['text'] ?? null;
    $check($pair('en') === 'EN' && $pair('fr') === 'DE', 'A page must open in the main language if it does not have the one of the editor');
    $codes = static fn (string $page): array => array_column(array_filter($find($panel('dropdowns/pages/' . $page . '/languages', language: 'fr'), 'options'), is_array(...)), 'current', 'code');
    $check($codes('pair') === ['de' => true, 'en' => false], 'The button must only offer the languages of the page');
    $check($codes('whole') === ['de' => false, 'en' => false, 'fr' => true], 'Other pages must offer all languages');

    // ## Files
    $save('pages/record', ['name' => 'New', 'language' => 'fr']);
    $check(in_array('record.en.txt', $files('record'), true) === false, 'The page must only be saved in the main language');
    $content = $boot()->page('record')->content('de');
    $check($content->get('name')->value() === 'New' && $content->get('language')->value() === 'fr', 'The page must keep all values, also of a field called language');

    $save('pages/record', ['name' => 'Query'], ['language' => 'en']);
    $check($boot()->page('record')->content('de')->get('name')->value() === 'Query', 'The language in the query must be replaced as well');

    $save('pages/record/files/scan.csv', ['note' => 'Signed']);
    $save('pages/record/files/photo.csv', ['alt' => 'Portrait']);
    $check(
        $files('record') === ['photo.csv.de.txt', 'photo.csv.en.txt', 'record.de.txt', 'scan.csv.de.txt'],
        'A file must be saved in its own languages'
    );

    $save('pages/pair', ['name' => 'Hello']);
    $save('pages/pair', ['name' => 'Hallo'], language: 'fr');
    $names = array_map(static fn (string $language): string => $boot()->page('pair')->content($language)->get('name')->value(), ['de', 'en']);
    $check($files('pair') === ['pair.de.txt', 'pair.en.txt'] && $names === ['Hallo', 'Hello'], 'A page must be saved in the languages it has');
    $save('pages/whole', ['text' => 'Salut'], language: 'fr');
    $check($files('whole') === ['whole.de.txt', 'whole.fr.txt'], 'Other pages must be saved in the language of the editor');

    // ## New pages
    $check($locked($panel('dialogs/pages/create', ['template' => 'record']), 'name') === false, 'The fields for a new page must not be locked');
    $panel('dialogs/pages/create', body: ['template' => 'record', 'name' => 'Added']);
    $check($files('added') === ['record.de.txt'] && $boot()->page('added')->content('de')->get('name')->value() === 'Added', 'A new page must keep its values');
} finally {
    Dir::remove($root);
}

echo "Language scopes: blueprints, inheritance, Panel, button, API, files and new pages passed.\n";
