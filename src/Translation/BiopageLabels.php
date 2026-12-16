<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Translation;

final class BiopageLabels
{
    /**
     * @param  array<string, float|int|string>  $replace
     */
    public static function text(string $key, array $replace = []): string
    {
        $translated = __("filament-biopage::biopage.{$key}", $replace);

        return is_string($translated) ? $translated : $key;
    }
}
