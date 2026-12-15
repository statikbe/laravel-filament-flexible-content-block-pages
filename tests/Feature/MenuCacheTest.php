<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Statikbe\FilamentFlexibleContentBlockPages\Components\Menu as MenuComponent;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Menu;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Page;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Tag;
use Statikbe\FilamentFlexibleContentBlockPages\Observers\LinkedMenuCacheObserver;
use Statikbe\FilamentFlexibleContentBlockPages\Tests\Fixtures\CustomPage;
use Statikbe\FilamentFlexibleContentBlockPages\Tests\Fixtures\LinkableTag;

function renderedMenuItem(string $code, string $locale = 'en'): object
{
    return (new MenuComponent($code, locale: $locale))->items->first();
}

function menuIsCached(string $code, string $locale): bool
{
    return Cache::has(MenuComponent::getMenuCacheKey($code, $locale));
}

function cacheMenu(string $code): void
{
    foreach (['en', 'es'] as $locale) {
        new MenuComponent($code, locale: $locale);
        expect(menuIsCached($code, $locale))->toBeTrue();
    }
}

it('clears the cache of a menu linking to a page when the page is saved, in all locales', function () {
    $page = Page::factory()->create();
    $menu = Menu::factory()->create(['code' => 'header']);
    MenuItem::factory()->forMenu($menu)->linkedTo($page)->create();
    cacheMenu('header');

    $page->setTranslation('intro', 'en', 'Changed intro')->save();

    expect(menuIsCached('header', 'en'))->toBeFalse()
        ->and(menuIsCached('header', 'es'))->toBeFalse();
});

it('clears the caches of every menu linking to the page', function () {
    $page = Page::factory()->create();
    foreach (['header', 'footer'] as $code) {
        MenuItem::factory()->forMenu(Menu::factory()->create(['code' => $code]))->linkedTo($page)->create();
        cacheMenu($code);
    }

    $page->setTranslation('intro', 'en', 'Changed intro')->save();

    expect(menuIsCached('header', 'en'))->toBeFalse()
        ->and(menuIsCached('footer', 'en'))->toBeFalse();
});

it('renders the new page url after a slug change', function () {
    $page = Page::factory()->create(['slug' => ['en' => 'old-slug', 'es' => 'viejo']]);
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->create();
    expect(renderedMenuItem('header')->url)->toEndWith('/old-slug');

    $page->setTranslation('slug', 'en', 'new-slug')->save();

    expect(renderedMenuItem('header')->url)->toEndWith('/new-slug');
});

it('renders the page url for a slug added in a new locale', function () {
    $page = Page::factory()->create(['title' => ['en' => 'English only'], 'slug' => ['en' => 'english-only']]);
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->create();
    expect(renderedMenuItem('header', 'es')->url)->not->toEndWith('/nuevo');

    $page->setTranslation('title', 'es', 'Nuevo')->setTranslation('slug', 'es', 'nuevo')->save();

    expect(renderedMenuItem('header', 'es')->url)->toEndWith('/es/nuevo');
});

it('renders the new page title as label of a menu item that uses the model title', function () {
    $page = Page::factory()->create(['title' => ['en' => 'Old title', 'es' => 'Viejo']]);
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->useModelTitle()->create();
    expect(renderedMenuItem('header')->label)->toBe('Old title');

    $page->setTranslation('title', 'en', 'New title')->save();

    expect(renderedMenuItem('header')->label)->toBe('New title');
});

it('renders the new url of a child and grandchild page after the slug of their ancestor changes', function () {
    $grandparent = Page::factory()->create(['slug' => ['en' => 'old', 'es' => 'viejo']]);
    $parent = Page::factory()->childOf($grandparent)->create(['slug' => ['en' => 'parent', 'es' => 'padre']]);
    $child = Page::factory()->childOf($parent)->create(['slug' => ['en' => 'child', 'es' => 'hijo']]);
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'parent-menu']))->linkedTo($parent)->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'child-menu']))->linkedTo($child)->create();
    expect(renderedMenuItem('parent-menu')->url)->toEndWith('/old/parent')
        ->and(renderedMenuItem('child-menu')->url)->toEndWith('/old/parent/child');

    $grandparent->setTranslation('slug', 'en', 'new')->save();

    expect(renderedMenuItem('parent-menu')->url)->toEndWith('/new/parent')
        ->and(renderedMenuItem('child-menu')->url)->toEndWith('/new/parent/child');
});

it('renders the new url after the page moves to another parent', function () {
    $oldParent = Page::factory()->create(['slug' => ['en' => 'old-parent', 'es' => 'viejo']]);
    $newParent = Page::factory()->create(['slug' => ['en' => 'new-parent', 'es' => 'nuevo']]);
    $page = Page::factory()->childOf($oldParent)->create(['slug' => ['en' => 'page', 'es' => 'pagina']]);
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->create();
    expect(renderedMenuItem('header')->url)->toEndWith('/old-parent/page');

    $page->update(['parent_id' => $newParent->id]);

    expect(renderedMenuItem('header')->url)->toEndWith('/new-parent/page');
});

it('clears the menu cache only after the transaction that saves the page commits', function () {
    $page = Page::factory()->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->create();
    cacheMenu('header');

    DB::transaction(function () use ($page) {
        $page->setTranslation('intro', 'en', 'Changed intro')->save();

        // a request rebuilding the menu now would still read the old data:
        expect(menuIsCached('header', 'en'))->toBeTrue();
    });

    expect(menuIsCached('header', 'en'))->toBeFalse();
});

it('does not clear menu caches when a page that is not linked from a menu is saved', function () {
    $linkedPage = Page::factory()->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($linkedPage)->create();
    cacheMenu('header');

    Page::factory()->create()->setTranslation('intro', 'en', 'Changed intro')->save();

    expect(menuIsCached('header', 'en'))->toBeTrue()
        ->and(menuIsCached('header', 'es'))->toBeTrue();
});

it('clears the menu caches when a linked model that allows deletion is deleted', function () {
    Relation::morphMap(['linkable-tag' => LinkableTag::class]);
    config()->set('filament-flexible-content-block-pages.menu.linkable_models', [LinkableTag::class]);
    LinkedMenuCacheObserver::observeLinkableModels();
    $tag = LinkableTag::forceCreate(Tag::factory()->raw());
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->create([
        'link_type' => $tag->getMorphClass(),
        'linkable_type' => $tag->getMorphClass(),
        'linkable_id' => $tag->getKey(),
    ]);
    // seeded directly: rendering eager loads the page ancestors, which a tag does not have.
    foreach (['en', 'es'] as $locale) {
        Cache::forever(MenuComponent::getMenuCacheKey('header', $locale), 'cached menu');
    }

    $tag->delete();

    expect(menuIsCached('header', 'en'))->toBeFalse()
        ->and(menuIsCached('header', 'es'))->toBeFalse();
});

it('clears the menu caches when a custom page model that is not in the linkable models config is saved', function () {
    // the default config only lists the package's Page, whose observers do not fire for a subclass:
    config()->set('filament-flexible-content-block-pages.models.pages', CustomPage::class);
    LinkedMenuCacheObserver::observeLinkableModels();
    $page = CustomPage::factory()->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->create([
        'link_type' => $page->getMorphClass(),
        'linkable_type' => $page->getMorphClass(),
        'linkable_id' => $page->getKey(),
    ]);
    foreach (['en', 'es'] as $locale) {
        Cache::forever(MenuComponent::getMenuCacheKey('header', $locale), 'cached menu');
    }

    $page->setTranslation('intro', 'en', 'Changed intro')->save();

    expect(menuIsCached('header', 'en'))->toBeFalse()
        ->and(menuIsCached('header', 'es'))->toBeFalse();
});

it('clears the menu caches of a page and its descendants in one query', function () {
    $grandparent = Page::factory()->create();
    $parent = Page::factory()->childOf($grandparent)->create();
    $child = Page::factory()->childOf($parent)->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'child-menu']))->linkedTo($child)->create();
    cacheMenu('child-menu');

    DB::enableQueryLog();
    $grandparent->clearLinkedMenuCaches();

    expect(DB::getQueryLog())->toHaveCount(1)
        ->and(menuIsCached('child-menu', 'en'))->toBeFalse();
});

it('clears the menu caches without lazy loading relations', function () {
    $parent = Page::factory()->create();
    $page = Page::factory()->childOf($parent)->create();
    MenuItem::factory()->forMenu(Menu::factory()->create(['code' => 'header']))->linkedTo($page)->create();
    cacheMenu('header');

    Model::shouldBeStrict();
    try {
        // lazy loading is only reported for models retrieved in strict mode, together with other models:
        $page = Page::query()->get()->firstWhere('id', $page->getKey());
        $page->setTranslation('intro', 'en', 'Changed intro')->save();
    } finally {
        Model::shouldBeStrict(false);
    }

    expect(menuIsCached('header', 'en'))->toBeFalse();
});
