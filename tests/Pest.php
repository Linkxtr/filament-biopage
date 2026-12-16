<?php

declare(strict_types=1);

use Linkxtr\FilamentBiopage\Tests\TestCase;
use Linkxtr\QrCode\Support\Environment;

pest()
    ->extend(TestCase::class)
    ->afterEach(function (): void {
        Environment::clearMocks();
    })
    ->in(__DIR__);
