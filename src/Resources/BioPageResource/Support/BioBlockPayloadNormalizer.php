<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Support;

use Linkxtr\Biopage\Enums\BlockType;

final class BioBlockPayloadNormalizer
{
    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    public static function normalize(array $item): array
    {
        $rawType = $item['type'] ?? BlockType::Link->value;
        $typeValue = is_string($rawType) ? $rawType : BlockType::Link->value;
        $type = BlockType::tryFrom($typeValue) ?? BlockType::Link;

        /** @var array<string, mixed> $rawPayload */
        $rawPayload = is_array($item['payload'] ?? null) ? $item['payload'] : [];

        return [
            'type' => $type->value,
            'label' => $type === BlockType::Divider ? null : ($item['label'] ?? null),
            'url' => in_array($type, [BlockType::Link, BlockType::Social], true) ? ($item['url'] ?? null) : null,
            'payload' => self::normalizePayload($type, $rawPayload),
            'is_active' => (bool) ($item['is_active'] ?? true),
            'starts_at' => $item['starts_at'] ?? null,
            'ends_at' => $item['ends_at'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private static function normalizePayload(BlockType $type, array $payload): ?array
    {
        return match ($type) {
            BlockType::Link, BlockType::Heading => self::subtitlePayload($payload),
            BlockType::Social => ['platform' => $payload['platform'] ?? null],
            BlockType::Contact => self::contactPayload($payload),
            BlockType::Text => ['body' => $payload['body'] ?? null],
            BlockType::Divider => null,
            BlockType::QrCard => self::qrCardPayload($payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{subtitle: string}|null
     */
    private static function subtitlePayload(array $payload): ?array
    {
        $subtitle = $payload['subtitle'] ?? null;

        return is_string($subtitle) && trim($subtitle) !== ''
            ? ['subtitle' => trim($subtitle)]
            : null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, string>
     */
    private static function contactPayload(array $payload): array
    {
        $result = [];
        foreach (['email', 'phone', 'whatsapp', 'website', 'location'] as $field) {
            $value = $payload[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $result[$field] = trim($value);
            }
        }

        return $result;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, int|string>|null
     */
    private static function qrCardPayload(array $payload): ?array
    {
        $result = [];
        $caption = $payload['caption'] ?? null;
        if (is_string($caption) && trim($caption) !== '') {
            $result['caption'] = trim($caption);
        }

        $size = filter_var($payload['size'] ?? null, FILTER_VALIDATE_INT);
        if (is_int($size) && $size > 0) {
            $result['size'] = $size;
        }

        return $result === [] ? null : $result;
    }
}
