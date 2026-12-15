<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Components\Data;

use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Collection;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Menu;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlocks\Models\Contracts\HasParent;

class MenuData
{
    public function __construct(
        public string $name,
        public ?string $title,
        public ?string $style,
        public Collection $items,
    ) {}

    public static function create(Menu $menu, string $locale): self
    {
        $maxDepth = $menu->getEffectiveMaxDepth();

        // eager load relationships:
        $relations = ['linkable' => static::eagerLoadLinkable(...)];
        $currentPath = '';
        $depth = 1;

        while ($depth <= $maxDepth) {
            $currentPath .= $depth === 1 ? 'children' : '.children';
            $relations[$currentPath] = function ($query) {
                $query->visible()->ordered()->with(['linkable' => static::eagerLoadLinkable(...)]);
            };
            $depth++;
        }

        // Get only top-level menu items with their visible children based on max depth
        $menuItemsData = $menu->menuItems()
            ->with($relations)
            ->visible() /** @phpstan-ignore method.notFound */
            ->ordered()
            ->get()
            ->map(function (MenuItem $item) use ($locale) {
                return MenuItemData::create($item, $locale);
            });

        return new self(
            $menu->name,
            $menu->getDisplayTitle($locale),
            $menu->style,
            $menuItemsData,
        );
    }

    /**
     * Page URLs contain the slugs of the parent and grandparent, so these are eager loaded for linked models with a
     * parent. Other linkable models, e.g. tags or products, often have no parent relation.
     */
    protected static function eagerLoadLinkable(MorphTo $linkable): void
    {
        $config = FilamentFlexibleContentBlockPages::config();

        $linkableModelsWithParent = collect([$config->getPageModel()::class, ...$config->getMenuLinkableModels()])
            ->filter(fn (mixed $class) => is_string($class) && is_subclass_of($class, HasParent::class))
            ->unique()
            ->mapWithKeys(fn (string $class) => [$class => ['parent.parent']])
            ->all();

        $linkable->morphWith($linkableModelsWithParent);
    }
}
