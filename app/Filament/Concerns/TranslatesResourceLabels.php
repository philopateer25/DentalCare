<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

/**
 * Runs a Resource's model / navigation labels through the translator.
 * Filament does not translate the static $modelLabel / $navigationLabel / $navigationGroup properties.
 */
trait TranslatesResourceLabels
{
    public static function getModelLabel(): string
    {
        return __(parent::getModelLabel());
    }

    public static function getPluralModelLabel(): string
    {
        return __(parent::getPluralModelLabel());
    }

    public static function getNavigationLabel(): string
    {
        return __(parent::getNavigationLabel());
    }

    public static function getNavigationGroup(): ?string
    {
        $group = parent::getNavigationGroup();

        return $group === null ? null : __($group);
    }
}
