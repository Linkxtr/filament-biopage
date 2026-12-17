<?php

declare(strict_types=1);

namespace Linkxtr\FilamentBiopage\Tests;

use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Linkxtr\Biopage\BioPageServiceProvider;
use Linkxtr\FilamentBiopage\FilamentBiopageServiceProvider;
use Linkxtr\FilamentBiopage\Tests\Fixtures\AdminPanelProvider;
use Linkxtr\FilamentBiopage\Tests\Fixtures\TenantedPanelProvider;
use Linkxtr\FilamentLinks\FilamentLinksServiceProvider;
use Linkxtr\FilamentQrCode\FilamentQrCodeServiceProvider;
use Linkxtr\Links\LinksServiceProvider;
use Linkxtr\QrCode\QrCodeServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpDatabase();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            LivewireServiceProvider::class,
            SupportServiceProvider::class,
            NotificationsServiceProvider::class,
            TablesServiceProvider::class,
            InfolistsServiceProvider::class,
            FormsServiceProvider::class,
            SchemasServiceProvider::class,
            ActionsServiceProvider::class,
            WidgetsServiceProvider::class,
            QrCodeServiceProvider::class,
            FilamentQrCodeServiceProvider::class,
            LinksServiceProvider::class,
            BioPageServiceProvider::class,
            FilamentServiceProvider::class,
            FilamentLinksServiceProvider::class,
            FilamentBiopageServiceProvider::class,
            AdminPanelProvider::class,
            TenantedPanelProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        config()->set('database.default', 'testing');
        config()->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        config()->set('app.key', 'base64:Hupx3yAyWxxx/z9eQV+IUQJxUibu/LYqSQDYv6ujnfY=');
    }

    private function setUpDatabase(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('uuid', 64)->nullable()->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        /** @var Migration $linksMigration */
        $linksMigration = require __DIR__.'/../vendor/linkxtr/laravel-links/database/migrations/create_laravel_links_tables.php.stub';
        $linksMigration->up();

        /** @var Migration $biopageMigration */
        $biopageMigration = require __DIR__.'/../vendor/linkxtr/laravel-biopage/database/migrations/create_laravel_biopage_tables.php.stub';
        $biopageMigration->up();
    }
}
