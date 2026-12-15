<?php

use Illuminate\Support\Facades\DB;
use SolutionForest\FilamentTree\Support\Utils;
use Statikbe\FilamentFlexibleContentBlockPages\Components\Menu as MenuComponent;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Menu;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Page;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Tag;

it('can create a menu with code', function () {
    $menu = Menu::factory()->create([
        'name' => 'Main Navigation',
        'code' => 'main-nav',
        'style' => 'horizontal',
    ]);

    expect($menu)->toBeInstanceOf(Menu::class)
        ->and($menu->name)->toBe('Main Navigation')
        ->and($menu->code)->toBe('main-nav')
        ->and($menu->style)->toBe('horizontal');
});

it('retrieves menu by code', function () {
    $menu = Menu::factory()->main()->create();

    $foundMenu = Menu::code('main')->first();

    expect($foundMenu)->not->toBeNull()
        ->and($foundMenu->id)->toBe($menu->id);
});

it('returns top-level menu items only via menuItems relationship', function () {
    $menu = Menu::factory()->create();
    $topLevelItem = MenuItem::factory()->forMenu($menu)->create(['parent_id' => Utils::defaultParentId()]);
    $childItem = MenuItem::factory()->childOf($topLevelItem)->create();

    $menuItems = $menu->menuItems;

    expect($menuItems)->toHaveCount(1)
        ->and($menuItems->first()->id)->toBe($topLevelItem->id);
});

it('returns all menu items via allMenuItems relationship', function () {
    $menu = Menu::factory()->create();
    $topLevelItem = MenuItem::factory()->forMenu($menu)->create(['parent_id' => Utils::defaultParentId()]);
    $childItem = MenuItem::factory()->childOf($topLevelItem)->create();

    $allMenuItems = $menu->allMenuItems;

    expect($allMenuItems)->toHaveCount(2);
});

it('returns effective style when set', function () {
    $menu = Menu::factory()->withStyle('horizontal')->create();

    expect($menu->getEffectiveStyle())->toBe('horizontal');
});

it('returns default style when not set', function () {
    $menu = Menu::factory()->create(['style' => '']);

    expect($menu->getEffectiveStyle())->toBe('default');
});

it('returns effective max depth when set', function () {
    $menu = Menu::factory()->withMaxDepth(3)->create();

    expect($menu->getEffectiveMaxDepth())->toBe(3);
});

it('returns default max depth when not set', function () {
    $menu = Menu::factory()->create(['max_depth' => null]);

    // Default from config is 2
    expect($menu->getEffectiveMaxDepth())->toBe(2);
});

it('returns display title in correct locale', function () {
    $menu = Menu::factory()->create([
        'title' => ['en' => 'Navigation', 'es' => 'Navegacion'],
    ]);

    app()->setLocale('en');
    expect($menu->getDisplayTitle())->toBe('Navigation');

    app()->setLocale('es');
    expect($menu->getDisplayTitle('es'))->toBe('Navegacion');
});

it('returns null for display title when not set', function () {
    $menu = Menu::factory()->create(['title' => null]);

    expect($menu->getDisplayTitle())->toBeNull();
});

it('returns correct morph class', function () {
    $menu = Menu::factory()->create();

    expect($menu->getMorphClass())->toBe('filament-flexible-content-block-pages::menu');
});

function linkMenuItemTo(MenuItem $menuItem, Tag $tag): MenuItem
{
    $menuItem->update([
        'link_type' => $tag->getMorphClass(),
        'linkable_type' => $tag->getMorphClass(),
        'linkable_id' => $tag->getKey(),
    ]);

    return $menuItem;
}

it('renders a menu with items linking to a model without parent relation', function () {
    $menu = Menu::factory()->create(['code' => 'header']);
    $tag = Tag::factory()->withSlug('news')->create();
    $page = Page::factory()->create(['slug' => ['en' => 'about', 'es' => 'sobre']]);
    $tagItem = linkMenuItemTo(MenuItem::factory()->forMenu($menu)->create(['order' => 1]), $tag);
    MenuItem::factory()->forMenu($menu)->linkedTo($page)->create(['order' => 2]);
    linkMenuItemTo(MenuItem::factory()->childOf($tagItem)->create(), $tag);

    $items = (new MenuComponent('header', locale: 'en'))->items;

    expect($items->pluck('url')->all())->toBe([$tag->getViewUrl('en'), $page->getViewUrl('en')])
        ->and($items->first()->children->first()->url)->toBe($tag->getViewUrl('en'));
});

it('eager loads the ancestors of linked pages to build their urls', function () {
    $grandparent = Page::factory()->create(['slug' => ['en' => 'grandparent', 'es' => 'abuelo']]);
    $parent = Page::factory()->childOf($grandparent)->create(['slug' => ['en' => 'parent', 'es' => 'padre']]);

    $countRenderQueries = function (string $code, int $itemCount) use ($parent): int {
        $menu = Menu::factory()->create(['code' => $code]);
        foreach (range(1, $itemCount) as $order) {
            $child = Page::factory()->childOf($parent)->create();
            $item = MenuItem::factory()->forMenu($menu)->linkedTo($child)->create(['order' => $order]);
            MenuItem::factory()->childOf($item)->linkedTo($child)->create();
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $items = (new MenuComponent($code, locale: 'en'))->items;
        DB::disableQueryLog();

        expect($items)->toHaveCount($itemCount)
            ->and($items->first()->url)->toContain('/grandparent/parent/')
            ->and($items->first()->children->first()->url)->toContain('/grandparent/parent/');

        return count(DB::getQueryLog());
    };

    expect($countRenderQueries('three-items', 3))->toBe($countRenderQueries('one-item', 1));
});
