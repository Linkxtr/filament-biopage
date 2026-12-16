<?php

declare(strict_types=1);

use Linkxtr\Biopage\Enums\BioPageStatus;
use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\Biopage\Enums\SocialPlatform;
use Linkxtr\Biopage\Models\BioBlock;
use Linkxtr\Biopage\Models\BioPage;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Support\BioBlockPayloadNormalizer;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Support\BioPageBlockSynchronizer;
use Linkxtr\Links\Models\Link;
use Linkxtr\Links\Models\LinkCampaign;

covers(BioPageBlockSynchronizer::class, BioBlockPayloadNormalizer::class);

it('normalizes form block payloads for all 7 block types', function (): void {
    $linkWithSubtitle = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Link->value,
        'label' => 'Shop',
        'url' => 'https://example.com/shop',
        'payload' => ['subtitle' => '  New arrivals  ', 'body' => 'ignored'],
        'is_active' => 0,
        'starts_at' => '2026-01-01 00:00:00',
        'ends_at' => '2026-12-31 23:59:59',
    ]);
    expect($linkWithSubtitle)->toBe([
        'type' => BlockType::Link->value,
        'label' => 'Shop',
        'url' => 'https://example.com/shop',
        'payload' => ['subtitle' => 'New arrivals'],
        'is_active' => false,
        'starts_at' => '2026-01-01 00:00:00',
        'ends_at' => '2026-12-31 23:59:59',
    ]);

    $linkNoSubtitle = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Link->value,
        'label' => 'Docs',
        'url' => 'https://example.com/docs',
        'payload' => ['subtitle' => '   '],
    ]);
    expect($linkNoSubtitle['payload'])->toBeNull()
        ->and($linkNoSubtitle['is_active'])->toBeTrue();

    $social = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Social->value,
        'label' => '',
        'url' => 'https://instagram.com/linkxtr',
        'payload' => ['platform' => SocialPlatform::Instagram->value],
    ]);
    expect($social['url'])->toBe('https://instagram.com/linkxtr')
        ->and($social['payload'])->toBe(['platform' => 'instagram']);

    $contact = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Contact->value,
        'label' => 'Reach out',
        'url' => 'https://should-be-cleared.test',
        'payload' => [
            'email' => '  hello@example.com  ',
            'phone' => ' +201111111111 ',
            'whatsapp' => ' +201222222222 ',
            'website' => ' https://example.com ',
            'location' => ' Cairo ',
        ],
    ]);
    expect($contact['url'])->toBeNull()
        ->and($contact['payload'])->toBe([
            'email' => 'hello@example.com',
            'phone' => '+201111111111',
            'whatsapp' => '+201222222222',
            'website' => 'https://example.com',
            'location' => 'Cairo',
        ]);

    $contactWhitespace = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Contact->value,
        'payload' => ['email' => '   '],
    ]);
    expect($contactWhitespace['payload'])->toBe([]);

    $heading = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Heading->value,
        'label' => 'Featured',
        'payload' => ['subtitle' => 'Top picks'],
    ]);
    expect($heading['url'])->toBeNull()
        ->and($heading['payload'])->toBe(['subtitle' => 'Top picks']);

    $text = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Text->value,
        'label' => 'About',
        'payload' => ['body' => 'Welcome to my bio page.'],
    ]);
    expect($text['url'])->toBeNull()
        ->and($text['payload'])->toBe(['body' => 'Welcome to my bio page.']);

    $divider = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::Divider->value,
        'label' => 'Ignored',
        'url' => 'https://ignored.test',
        'payload' => ['subtitle' => 'ignored'],
    ]);
    expect($divider['label'])->toBeNull()
        ->and($divider['url'])->toBeNull()
        ->and($divider['payload'])->toBeNull();

    $qrWithOptions = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::QrCard->value,
        'label' => 'Scan me',
        'payload' => ['caption' => '  Share this card  ', 'size' => '1'],
    ]);
    expect($qrWithOptions['url'])->toBeNull()
        ->and($qrWithOptions['payload'])->toBe(['caption' => 'Share this card', 'size' => 1])
        ->and($qrWithOptions['payload']['size'])->toBeInt();

    $qrEmpty = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::QrCard->value,
        'payload' => ['caption' => '   ', 'size' => '0'],
    ]);
    expect($qrEmpty['payload'])->toBeNull();

    $qrNegative = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::QrCard->value,
        'payload' => ['caption' => '', 'size' => '-5'],
    ]);
    expect($qrNegative['payload'])->toBeNull();

    $qrNonNumeric = BioBlockPayloadNormalizer::normalize([
        'type' => BlockType::QrCard->value,
        'payload' => ['caption' => '', 'size' => 'abc'],
    ]);
    expect($qrNonNumeric['payload'])->toBeNull();
});

it('creates, hydrates, updates, reorders, and deletes blocks while syncing short links', function (): void {
    $campaign = LinkCampaign::factory()->create(['name' => 'Launch']);

    $created = BioPageBlockSynchronizer::createWithBlocks([
        'handle' => 'Khaled',
        'display_name' => 'Khaled Sadek',
        'status' => BioPageStatus::Published->value,
        'campaign_id' => $campaign->id,
        'theme' => ['primary_color' => '#FF5600', 'mode' => 'dark'],
        'blocks' => [
            [
                'type' => BlockType::Heading->value,
                'label' => 'Links',
                'payload' => ['subtitle' => 'Start here'],
            ],
            [
                'type' => BlockType::Link->value,
                'label' => 'Website',
                'url' => 'https://example.com',
                'payload' => ['subtitle' => 'Main site'],
            ],
            [
                'type' => BlockType::Divider->value,
            ],
        ],
    ]);

    expect($created->handle)->toBe('khaled')
        ->and($created->blocks()->count())->toBe(3);

    /** @var BioBlock $linkBlock */
    $linkBlock = $created->blocks()->where('type', BlockType::Link->value)->firstOrFail();
    expect($linkBlock->link_id)->not->toBeNull()
        ->and($linkBlock->link?->destination_url)->toBe('https://example.com')
        ->and($linkBlock->link?->campaign_id)->toBe($campaign->id);

    $formData = BioPageBlockSynchronizer::toFormData($created);
    expect($formData['theme'])->toBe(['primary_color' => '#ff5600', 'mode' => 'dark'])
        ->and($formData['blocks'])->toHaveCount(3)
        ->and($formData['blocks'][0]['type'])->toBe('heading')
        ->and($formData['blocks'][0]['label'])->toBe('Links')
        ->and($formData['blocks'][0]['payload'])->toBe(['subtitle' => 'Start here'])
        ->and($formData['blocks'][1]['id'])->toBe($linkBlock->id)
        ->and($formData['blocks'][1]['url'])->toBe('https://example.com')
        ->and($formData['blocks'][1]['is_active'])->toBeTrue()
        ->and($formData['blocks'][1])->toHaveKeys(['starts_at', 'ends_at'])
        ->and($formData['blocks'][2]['payload'])->toBe([]);

    /** @var BioBlock $headingBlock */
    $headingBlock = $created->blocks()->where('type', BlockType::Heading->value)->firstOrFail();

    $updated = BioPageBlockSynchronizer::updateWithBlocks($created, [
        'handle' => 'khaled',
        'display_name' => 'Khaled Updated',
        'blocks' => [
            [
                'id' => (string) $linkBlock->id,
                'type' => BlockType::Link->value,
                'label' => 'Updated Website',
                'url' => 'https://example.org/new',
                'payload' => ['subtitle' => 'Updated'],
            ],
            [
                'id' => 999999,
                'type' => BlockType::Text->value,
                'label' => 'Note',
                'payload' => ['body' => 'Hello world'],
            ],
        ],
    ]);

    expect($updated->display_name)->toBe('Khaled Updated')
        ->and($updated->blocks()->count())->toBe(2)
        ->and(BioBlock::query()->find($headingBlock->id))->toBeNull();

    $reordered = $updated->blocks()->get();
    expect($reordered[0]->id)->toBe($linkBlock->id)
        ->and($reordered[0]->sort_order)->toBe(0)
        ->and($reordered[1]->type)->toBe(BlockType::Text)
        ->and($reordered[1]->sort_order)->toBe(1);

    /** @var Link $syncedLink */
    $syncedLink = Link::query()->findOrFail($linkBlock->link_id);
    expect($syncedLink->destination_url)->toBe('https://example.org/new')
        ->and($syncedLink->title)->toBe('Updated Website');
});

it('populates default theme when hydrating form data for a page without theme', function (): void {
    $page = BioPage::factory()->create([
        'handle' => 'no-theme',
        'theme' => null,
    ]);

    $formData = BioPageBlockSynchronizer::toFormData($page);
    expect($formData['theme'])->toBe([
        'primary_color' => '#ff5600',
        'mode' => 'system',
    ]);

    $nonArrayBlocks = BioPageBlockSynchronizer::createWithBlocks([
        'handle' => 'non-array-blocks',
        'display_name' => 'Non Array Blocks',
        'blocks' => 'invalid',
    ]);
    expect($nonArrayBlocks->blocks()->count())->toBe(0);
});
