<?php

use GrommasDietz\LanguageScopes\Button\LanguagesButton;
use GrommasDietz\LanguageScopes\Dropdown\LanguagesDropdownController;
use GrommasDietz\LanguageScopes\LanguageScope;
use Kirby\Cms\App;
use Kirby\Cms\ModelWithContent;

// Composer installations and the development playground already autoload the plugin and
// its dependencies. Only a manual installation loads the plugin's own vendor folder, so the development
// packages of a checkout never replace the site's.
if (!class_exists(\GrommasDietz\LanguageScopes\Button\LanguagesButton::class)) {
    $autoload = __DIR__ . '/vendor/autoload.php';

    if (is_file($autoload)) {
        require_once $autoload;
    } else {
        spl_autoload_register(static function (string $class): void {
            $prefix = 'GrommasDietz\\LanguageScopes\\';

            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = substr($class, strlen($prefix));
            $file = __DIR__ . '/lib/' . str_replace('\\', '/', $relative) . '.php';

            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

App::plugin(
    name: 'grommasdietz/language-scopes',
    extends: [
        'areas' => [
            'site' => fn (): array => [
                'buttons' => [
                    'languages' => fn (ModelWithContent $model): LanguagesButton => new LanguagesButton($model),
                ],
                'dropdowns' => [
                    'page.languages' => [
                        'pattern' => '(pages/[^/]+)/languages',
                        'options' => LanguagesDropdownController::class,
                    ],
                    'page.file.languages' => [
                        'pattern' => '(pages/[^/]+)/files/(:any)/languages',
                        'options' => LanguagesDropdownController::class,
                    ],
                ],
            ],
        ],
        'hooks' => [
            'route:before' => function (string|null $path): void {
                LanguageScope::adjustApi($this, (string)$path);
            },
            'panel.route:before' => function (string|null $path): void {
                LanguageScope::enter($this, (string)$path);
            },
            'panel.route:after' => function (): void {
                LanguageScope::leave($this);
            },
        ],
    ]
);
