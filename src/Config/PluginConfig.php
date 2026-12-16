<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Config;

final class PluginConfig
{
    public static function positiveInt(string $key, int $default): int
    {
        return self::resolvePositiveInt(config($key), $default);
    }

    public static function resolvePositiveInt(mixed $value, int $default): int
    {
        return is_numeric($value) && (int) $value > 0
            ? (int) $value
            : $default;
    }
}
