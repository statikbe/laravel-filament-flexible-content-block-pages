<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Statikbe\FilamentFlexibleContentBlockPages\Components\Menu as MenuComponent;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Observers\LinkedMenuCacheObserver;

/**
 * @property ?MenuItem $menuItem
 *
 * @mixin Model
 */
trait HasMenuItemTrait
{
    public function menuItem(): MorphOne
    {
        return $this->morphOne(MenuItem::class, 'linkable', 'linkable_type', 'linkable_id');
    }

    /**
     * Clears the cache of every menu with an item that links to this model, or to a model whose menu URL or label
     * depends on this model.
     *
     * @see LinkedMenuCacheObserver calls it when the model is saved or deleted.
     */
    public function clearLinkedMenuCaches(): void
    {
        $menuItemModel = FilamentFlexibleContentBlockPages::config()->getMenuItemModel();
        $menuModel = FilamentFlexibleContentBlockPages::config()->getMenuModel();

        $dependentKeys = $this->getMenuCacheDependentKeysQuery();

        // one query, with subqueries for the menu items and the dependent keys.
        // A model can be linked from several menus, e.g. a header and a footer menu.
        $linkingMenuIds = $menuItemModel->newQuery()
            ->select('menu_id')
            ->where('linkable_type', $this->getMorphClass())
            ->where(fn (Builder $query) => $query
                // the key itself is not selected from the database, as the model is gone after a delete:
                ->where('linkable_id', $this->getKey())
                ->when($dependentKeys, fn (Builder $query) => $query->orWhereIn('linkable_id', $dependentKeys))
            );

        $menuModel->newQuery()
            ->whereIn($menuModel->getKeyName(), $linkingMenuIds)
            ->pluck('code')
            ->filter()
            ->unique()
            ->each(fn (string $code) => MenuComponent::clearMenuCache($code));
    }

    /**
     * A query that selects the keys of other models of this type whose menu URL or label changes when this model
     * changes, or null if there are none. It is used as a subquery, so it must select only the key.
     */
    protected function getMenuCacheDependentKeysQuery(): ?Builder
    {
        return null;
    }
}
