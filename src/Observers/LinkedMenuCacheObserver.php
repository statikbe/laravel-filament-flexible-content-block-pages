<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Concerns\HasMenuItemTrait;

/**
 * Clears the cache of the menus that link to a model when it is saved or deleted, because the menu cache contains the
 * URL and label of every linked model.
 *
 * Observes the page model and every model in the `menu.linkable_models` config. It runs after the database transaction
 * commits, so a request in between cannot cache the old data again.
 *
 * @see HasMenuItemTrait::clearLinkedMenuCaches()
 */
class LinkedMenuCacheObserver implements ShouldHandleEventsAfterCommit
{
    public static function observeLinkableModels(): void
    {
        $config = FilamentFlexibleContentBlockPages::config();

        // model events are registered per class, so a custom page model is not observed through the package's Page:
        collect([$config->getPageModel()::class, ...$config->getMenuLinkableModels()])
            ->filter(fn (mixed $class) => is_string($class) && is_subclass_of($class, Model::class))
            ->unique()
            ->each(fn (string $class) => $class::observe(static::class));
    }

    public function saved(Model $model): void
    {
        $this->clearLinkedMenuCaches($model);
    }

    public function deleted(Model $model): void
    {
        $this->clearLinkedMenuCaches($model);
    }

    private function clearLinkedMenuCaches(Model $model): void
    {
        // linkable models implement it with HasMenuItemTrait:
        if (method_exists($model, 'clearLinkedMenuCaches')) {
            $model->clearLinkedMenuCaches();
        }
    }
}
