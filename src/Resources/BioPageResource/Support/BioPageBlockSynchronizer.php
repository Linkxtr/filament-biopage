<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Resources\BioPageResource\Support;

use Linkxtr\Biopage\Facades\BioPages;
use Linkxtr\Biopage\Models\BioBlock;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\Biopage\Services\ThemeValidator;

final class BioPageBlockSynchronizer
{
    /**
     * @return array<string, mixed>
     */
    public static function toFormData(BioPage $page): array
    {
        $theme = is_array($page->theme) && $page->theme !== []
            ? $page->theme
            : app(ThemeValidator::class)->resolveDefaults();

        $blocks = $page->blocks()
            ->get()
            ->map(static fn (BioBlock $block): array => [
                'id' => $block->id,
                'type' => $block->type->value,
                'label' => $block->label,
                'url' => $block->url,
                'payload' => $block->payload ?? [],
                'is_active' => $block->is_active,
                'starts_at' => $block->starts_at,
                'ends_at' => $block->ends_at,
            ])
            ->values()
            ->all();

        return [
            'theme' => $theme,
            'blocks' => $blocks,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function createWithBlocks(array $data): BioPage
    {
        $blocks = self::extractBlocks($data);
        unset($data['blocks']);

        $page = BioPages::create($data);

        foreach ($blocks as $blockItem) {
            BioPages::addBlock($page, BioBlockPayloadNormalizer::normalize($blockItem));
        }

        return $page->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function updateWithBlocks(BioPage $page, array $data): BioPage
    {
        $blocks = self::extractBlocks($data);
        unset($data['blocks']);

        $page = BioPages::update($page, $data);
        $existing = $page->blocks()->get()->keyBy('id');
        $orderedIds = [];
        $keptIds = [];

        foreach ($blocks as $blockItem) {
            $parsedId = filter_var($blockItem['id'] ?? null, FILTER_VALIDATE_INT);
            $blockId = is_int($parsedId) ? $parsedId : null;
            $attributes = BioBlockPayloadNormalizer::normalize($blockItem);

            if ($blockId !== null && $existing->has($blockId)) {
                /** @var BioBlock $current */
                $current = $existing->get($blockId);
                BioPages::updateBlock($current, $attributes);
                $keptIds[] = $blockId;
                $orderedIds[] = $blockId;

                continue;
            }

            $created = BioPages::addBlock($page, $attributes);
            $orderedIds[] = $created->id;
        }

        foreach ($existing as $id => $block) {
            if (! in_array($id, $keptIds, true)) {
                BioPages::deleteBlock($block);
            }
        }

        if ($orderedIds !== []) {
            $page = BioPages::reorderBlocks($page, $orderedIds);
        }

        return $page->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private static function extractBlocks(array $data): array
    {
        $rawBlocks = $data['blocks'] ?? [];
        if (! is_array($rawBlocks)) {
            return [];
        }

        $items = [];
        foreach ($rawBlocks as $block) {
            if (is_array($block)) {
                /** @var array<string, mixed> $block */
                $items[] = $block;
            }
        }

        return $items;
    }
}
