<?php

namespace GrommasDietz\LanguageScopes\Dropdown;

use GrommasDietz\LanguageScopes\LanguageScope;
use Kirby\Panel\Controller\Dropdown\LanguagesDropdownController as NativeLanguagesDropdownController;

/**
 * Kirby's list of languages, without those that the page does not have
 */
final class LanguagesDropdownController extends NativeLanguagesDropdownController
{
    public function load(): array
    {
        $scope = LanguageScope::of($this->model);

        return $scope === null ? parent::load() : array_values(array_filter(
            parent::load(),
            static fn (array|string $option): bool => is_array($option) === false || in_array($option['code'], $scope, true) === true
        ));
    }
}
