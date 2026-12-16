<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas;

use Closure;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Exceptions\InvalidHandleException;
use Linkxtr\Biopage\Services\BioPageUrlBuilder;
use Linkxtr\Biopage\Services\HandleValidator;
use Linkxtr\Biopage\Services\SafeUrlValidator;
use Linkxtr\Biopage\Services\ThemeValidator;

final class BioPageValidationRules
{
    public static function previewHandleUrl(mixed $handle): string
    {
        $normalized = is_string($handle) ? app(HandleValidator::class)->normalize($handle) : '';
        $effective = $normalized !== '' ? $normalized : 'your-handle';

        return app(BioPageUrlBuilder::class)->publicUrl($effective);
    }

    public static function handleRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                $fail('Bio page handle must be a string.');

                return;
            }

            try {
                app(HandleValidator::class)->validate($value);
            } catch (InvalidHandleException $exception) {
                $fail($exception->getMessage());
            }
        };
    }

    public static function avatarUrlRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || ! app(SafeUrlValidator::class)->isSafeUrl($value, ['http', 'https'])) {
                $fail('Avatar URL must be a valid http or https URL.');
            }
        };
    }

    public static function hexColorRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || ! app(ThemeValidator::class)->isValidHexColor($value)) {
                $fail('Theme primary color must be a valid 6-digit hex color (#RRGGBB).');
            }
        };
    }

    public static function blockUrlRule(mixed $blockType): Closure
    {
        $allowedSchemes = $blockType === BlockType::Link->value
            ? ['http', 'https', 'mailto', 'tel', 'sms']
            : ['http', 'https', 'mailto', 'tel'];

        return static function (string $attribute, mixed $value, Closure $fail) use ($allowedSchemes): void {
            if (! is_string($value) || ! app(SafeUrlValidator::class)->isSafeUrl($value, $allowedSchemes)) {
                $fail('Block URL must use a safe allowed scheme.');
            }
        };
    }
}
