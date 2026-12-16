<?php

declare(strict_types=1);

use Linkxtr\Biopage\Enums\BlockType;
use Linkxtr\FilamentBiopage\Resources\BioPageResource\Schemas\BioPageValidationRules;

covers(BioPageValidationRules::class);

it('previews canonical public url and falls back to your-handle when empty', function (): void {
    expect(BioPageValidationRules::previewHandleUrl('Khaled'))->toEndWith('/@khaled')
        ->and(BioPageValidationRules::previewHandleUrl('  '))->toEndWith('/@your-handle')
        ->and(BioPageValidationRules::previewHandleUrl(null))->toEndWith('/@your-handle');
});

it('validates handles, avatar urls, hex colors, and block urls', function (): void {
    $run = static function (Closure $rule, mixed $value): ?string {
        $error = null;
        $rule('field', $value, static function (string $message) use (&$error): void {
            $error = $message;
        });

        return $error;
    };

    expect($run(BioPageValidationRules::handleRule(), 'khaled'))->toBeNull()
        ->and($run(BioPageValidationRules::handleRule(), 'admin'))->not->toBeNull()
        ->and($run(BioPageValidationRules::handleRule(), 123))->not->toBeNull();

    expect($run(BioPageValidationRules::avatarUrlRule(), null))->toBeNull()
        ->and($run(BioPageValidationRules::avatarUrlRule(), ''))->toBeNull()
        ->and($run(BioPageValidationRules::avatarUrlRule(), 'http://example.com/a.png'))->toBeNull()
        ->and($run(BioPageValidationRules::avatarUrlRule(), 'https://example.com/a.png'))->toBeNull()
        ->and($run(BioPageValidationRules::avatarUrlRule(), 'javascript:alert(1)'))->not->toBeNull()
        ->and($run(BioPageValidationRules::avatarUrlRule(), 123))->not->toBeNull();

    expect($run(BioPageValidationRules::hexColorRule(), '#ff5600'))->toBeNull()
        ->and($run(BioPageValidationRules::hexColorRule(), 'invalid'))->not->toBeNull()
        ->and($run(BioPageValidationRules::hexColorRule(), 123))->not->toBeNull();

    $linkRule = BioPageValidationRules::blockUrlRule(BlockType::Link->value);
    $socialRule = BioPageValidationRules::blockUrlRule(BlockType::Social->value);

    expect($run($linkRule, 'http://example.com'))->toBeNull()
        ->and($run($linkRule, 'https://example.com'))->toBeNull()
        ->and($run($linkRule, 'mailto:team@example.com'))->toBeNull()
        ->and($run($linkRule, 'tel:+15551234567'))->toBeNull()
        ->and($run($linkRule, 'sms:+15551234567'))->toBeNull()
        ->and($run($linkRule, 'javascript:alert(1)'))->not->toBeNull()
        ->and($run($linkRule, 123))->not->toBeNull()
        ->and($run($socialRule, 'http://x.com/linkxtr'))->toBeNull()
        ->and($run($socialRule, 'https://x.com/linkxtr'))->toBeNull()
        ->and($run($socialRule, 'mailto:team@example.com'))->toBeNull()
        ->and($run($socialRule, 'tel:+15551234567'))->toBeNull()
        ->and($run($socialRule, 'sms:+15551234567'))->not->toBeNull();
});
