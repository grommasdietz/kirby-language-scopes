<?php

namespace GrommasDietz\LanguageScopes\Button;

use GrommasDietz\LanguageScopes\LanguageScope;
use Kirby\Cms\ModelWithContent;
use Kirby\Panel\Ui\Button\LanguagesButton as NativeLanguagesButton;

/**
 * Kirby's button to switch the language,
 * only where there is another one to switch to
 */
final class LanguagesButton extends NativeLanguagesButton
{
    public function render(): array|null
    {
        $scope = $this->model instanceof ModelWithContent ? LanguageScope::of($this->model) : null;

        return $scope !== null && count($scope) < 2 ? null : parent::render();
    }
}
