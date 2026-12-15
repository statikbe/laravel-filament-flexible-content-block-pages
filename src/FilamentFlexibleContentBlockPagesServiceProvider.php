<?php

namespace Statikbe\FilamentFlexibleContentBlockPages;

use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MissingPageRedirector\Redirector\Redirector;
use Statikbe\FilamentFlexibleContentBlockPages\Commands\GenerateSitemapCommand;
use Statikbe\FilamentFlexibleContentBlockPages\Commands\SeedDefaultsCommand;
use Statikbe\FilamentFlexibleContentBlockPages\Components\BaseLayout;
use Statikbe\FilamentFlexibleContentBlockPages\Components\EditPageButton;
use Statikbe\FilamentFlexibleContentBlockPages\Components\LanguageSwitch;
use Statikbe\FilamentFlexibleContentBlockPages\Components\Menu;
use Statikbe\FilamentFlexibleContentBlockPages\Components\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Listeners\SlugChangedListener;
use Statikbe\FilamentFlexibleContentBlockPages\Observers\LinkedMenuCacheObserver;
use Statikbe\FilamentFlexibleContentBlockPages\Observers\SettingsMediaObserver;
use Statikbe\FilamentFlexibleContentBlockPages\Services\Contracts\GeneratesSitemap;
use Statikbe\FilamentFlexibleContentBlockPages\Services\SitemapGeneratorService;
use Statikbe\FilamentFlexibleContentBlocks\Events\SlugChanged;
use Statikbe\FilamentFlexibleContentBlocks\FilamentFlexibleContentBlocks;

class FilamentFlexibleContentBlockPagesServiceProvider extends PackageServiceProvider
{
    const PACKAGE_PREFIX = 'filament-flexible-content-block-pages';

    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-'.self::PACKAGE_PREFIX)
            ->hasConfigFile()
            ->hasViews()
            ->hasAssets()
            ->hasMigrations([
                'create_filament_flexible_content_block_pages_table',
                'create_filament_flexible_content_block_pages_redirects_table',
                'create_filament_flexible_content_block_pages_settings_table',
                'create_filament_flexible_content_block_tags_table',
                'create_filament_flexible_content_block_menus_table',
                'create_filament_flexible_content_block_menu_items_table',
                'add_seo_robots_to_filament_flexible_content_block_pages_table',
            ])
            ->hasTranslations()
            ->hasCommands([
                SeedDefaultsCommand::class,
                GenerateSitemapCommand::class,
            ])
            ->hasViewComponents('flexible-pages',
                LanguageSwitch::class,
                BaseLayout::class,
                Menu::class,
                MenuItem::class,
                EditPageButton::class,
            );
    }

    public function packageBooted()
    {
        // add morph map
        Relation::morphMap(FilamentFlexibleContentBlockPages::config()->getMorphMap());

        $configName = $this->package->shortName();
        $this->mergeConfigFrom(__DIR__.'/../config/'.$configName.'.php', $configName);

        FilamentFlexibleContentBlocks::setLocales(LaravelLocalization::getSupportedLanguagesKeys());

        // Override spatie/laravel-missing-page-redirector's redirector - this runs after all packages are registered
        $this->app->bind(Redirector::class, config('filament-flexible-content-block-pages.redirects.redirector'));

        $this->registerPackagePublicAssetsRoute();

        // flush the settings cache when the settings media changes:
        $mediaModel = config('media-library.media_model', Media::class);
        $mediaModel::observe(SettingsMediaObserver::class);

        // clear the menu caches when a model linked from a menu changes:
        LinkedMenuCacheObserver::observeLinkableModels();
    }

    protected function registerPackagePublicAssetsRoute(): void
    {
        Route::get('flexible-pages/asset/{filename}', function (string $filename) {
            $allowed = [
                'edit-page-button.css' => 'text/css; charset=UTF-8',
            ];
            if (! array_key_exists($filename, $allowed)) {
                abort(404);
            }

            $path = dirname(__DIR__).'/resources/dist/'.$filename;
            if (! is_file($path)) {
                abort(404);
            }

            return response()->file($path, [
                'Content-Type' => $allowed[$filename],
                'Cache-Control' => 'public, max-age=604800',
            ]);
        })
            ->where('filename', '[a-z0-9._-]+')
            ->name('filament-flexible-content-block-pages.asset');
    }

    public function packageRegistered()
    {
        // Bind sitemap generator interface to the configured implementation
        $this->app->bind(
            GeneratesSitemap::class,
            config('filament-flexible-content-block-pages.sitemap.generator_service', SitemapGeneratorService::class)
        );

        // register slug changed listener
        Event::listen(SlugChanged::class, SlugChangedListener::class);
    }
}
