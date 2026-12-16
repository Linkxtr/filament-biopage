<?php

declare(strict_types=1);

use Linkxtr\FilamentBiopage\Translation\BiopageLabels;

covers(BiopageLabels::class);

it('resolves string translations and falls back to key when translation is non-string', function (): void {
    expect(BiopageLabels::text('navigation.label'))->toBe('Bio Pages')
        ->and(BiopageLabels::text('fields.handle_helper', ['url' => 'https://example.com/@khaled']))
        ->toBe('Public URL: https://example.com/@khaled')
        ->and(BiopageLabels::text('navigation'))->toBe('navigation');
});
