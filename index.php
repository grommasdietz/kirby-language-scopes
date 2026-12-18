<?php

use GrommasDietz\LanguageScopes\Button\LanguagesButton;
use GrommasDietz\LanguageScopes\Dropdown\LanguagesDropdownController;
use GrommasDietz\LanguageScopes\LanguageScope;
use Kirby\Cms\App;
use Kirby\Cms\ModelWithContent;

load([
    'GrommasDietz\\LanguageScopes\\Button\\LanguagesButton'               => 'src/Button/LanguagesButton.php',
    'GrommasDietz\\LanguageScopes\\Dropdown\\LanguagesDropdownController' => 'src/Dropdown/LanguagesDropdownController.php',
    'GrommasDietz\\LanguageScopes\\LanguageScope'                         => 'src/LanguageScope.php',
], __DIR__);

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
