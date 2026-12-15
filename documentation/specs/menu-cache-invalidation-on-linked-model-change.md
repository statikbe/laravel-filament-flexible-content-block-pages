# Spec: invalidate the menu cache when a linked page changes

Status: implemented

## Problem

A menu item that links to a page can keep showing a stale URL or label, for example an item rendered
with `href="#"` while the linked page is published and has a slug. Saving the menu or the menu item,
or flushing the cache, fixes it.

The menu component caches the complete menu, including the resolved URL and label of every item,
forever:

- `Components\Menu::getMenuData()` uses
  `Cache::rememberForever(Menu::getMenuCacheKey($code, $locale), ...)`.
- `Components\Data\MenuItemData::create()` stores `MenuItem::getCompleteUrl($locale)`, which for a
  linked page is `Page::getViewUrl($locale)`, and `MenuItem::getDisplayLabel($locale)`.

That cache is only cleared by `MenuObserver` and `MenuItemObserver`, i.e. when a menu or menu item is
saved. `PageObserver::updated()` and `deleted()` only call `$page->clearCache()`, which clears the
cached page models and URLs, not the menus that contain the page.

Any change to a linked page after the menu was cached therefore keeps serving the stale URL or label
until a menu (item) is saved or the cache is flushed. Examples:

- A menu item is created for a page that has no slug in a locale. The item is cached with an
  unusable URL. Filling in the slug afterwards does not refresh the menu.
- A slug changes. The menu keeps linking to the old URL; it only keeps working thanks to the
  redirect created by `SlugChangedListener`.
- The page title changes while the menu item uses the model title (`use_model_title`). The old label
  stays.
- A slug is added for a new locale. The menu in that locale keeps the old URL.
- The slug of a parent or grandparent page changes, or a page moves to another parent. A page URL
  contains the slugs of its parent and grandparent, so menus linking to the page, its children or its
  grandchildren keep the old URL. Saving the parent does not save its descendants.

Note on `#`: a linked page never resolves to `#`. `Page::getViewUrl()` does not check the publishing
dates or the slug, so an unpublished page gets its normal URL. `MenuItem::getCompleteUrl()` only
falls back to `#` when the linked model cannot be loaded (`linkable` is `null`). A menu that shows
`#` for a published page was cached while its linked page could not be loaded, and is fixed by this
change only once the page is saved.

## Goal

When a page (or another linkable model) is saved or deleted, every menu that contains a menu item
linking to it is rebuilt on the next request, so menus always show the current URL and label.

## Non-goals

- Changing the `SlugChanged` event or the redirect behaviour (see below).
- Time-based expiry of the menu cache. The cache stays `rememberForever` and is invalidated
  explicitly.

## Decision: model lifecycle, not `SlugChanged`

Hook into the model lifecycle (`saved` / `deleted`), not into the `SlugChanged` event:

- `SlugChanged` only fires when an existing slug changes. It does not cover publishing date changes,
  title changes, or a slug added for a new locale.
- `SlugChanged` is dispatched from the `updating` hook, before the record is written. A request that
  rebuilds the menu between the cache clear and the write caches the old data again. `saved` and
  `deleted` run after the write.

## Implementation

1. `HasMenuItemTrait` gets `clearLinkedMenuCaches()`, which clears the cache of every menu with an
   item linking to the model. Every linkable model already uses this trait (the README requires it,
   and `Page` gets it through `HasTitleMenuLabelTrait`), so it works for every model in
   `menu.linkable_models`, not only `Page`.

   It queries the menu item model directly, with the model classes resolved through
   `FilamentFlexibleContentBlockPages::config()`. `HasMenuItemTrait::menuItem()` is a `morphOne` and
   returns a single item, while a model can be linked from several menus (e.g. a header and a footer
   menu). The menu items are selected in a subquery, so their `linkable` relation is not loaded.

2. A new `Observers\LinkedMenuCacheObserver` calls it on `saved` (covers create and update) and
   `deleted`. The service provider registers it for the configured page model and every model in
   `menu.linkable_models`, so custom linkable models need no observer of their own. The page model
   is registered separately because model events are registered per class: an observer on the
   package's `Page` does not fire for a project's subclass of it.

   It implements `ShouldHandleEventsAfterCommit`: `saved` runs after the write but before the
   transaction commits, and a request in between would otherwise cache the old data again.

   It is a separate observer, so the package keeps clearing caches in observer classes.
   `PageObserver` is not changed, apart from a `@see` to it.

3. `getMenuCacheDependentKeysQuery()` selects the keys of other models of the same type whose menu
   URL or label depends on this model: by default none (`null`). `Page` overrides it to select its
   children and grandchildren, as their URLs contain its slug. It is a subquery, so clearing the
   caches is one query, for pages too. The model's own key is passed as a value, not selected,
   because the row no longer exists after a delete.

4. The README menu caching note describes this, that linkable models must be in
   `menu.linkable_models` to be observed, how to override `getMenuCacheDependentKeysQuery()`, and
   that project caches containing rendered menus are not covered.

## Not changing: `SlugChanged` for slugs added in a new locale

`HasTranslatedSlugAttributeTrait` (parent package) only reports locales that already had a slug, so
filling in a slug for a new locale does not dispatch `SlugChanged`. This is correct for what the
event is used for:

- `Listeners\SlugChangedListener` only creates a 301 redirect from the old URL to the new one. A new
  locale has no old URL, so there is nothing to redirect.
- Reporting it with `oldSlug => null` would break the listener: it passes the slug to
  `getUrl(Page $page, string $locale, string $slug)`, which throws a `TypeError` on `null`. Project
  listeners that build URLs from the old slug would end up redirecting `/{locale}/` to the new page.

With the cache fix hooked into `saved`, the menu side of this case is covered without touching the
event.

## Impact on other functionality

- **Performance:** every save of a linkable model runs one query for the linked menus, and a
  `Cache::forget` per supported locale per linked menu. No relations are loaded, so it does not trip
  `Model::preventLazyLoading()`. Menus are rebuilt lazily on the next frontend request. Page saves
  are infrequent editor actions, so this is negligible.
- **Redirects:** unchanged. The `SlugChanged` event and `SlugChangedListener` are not modified.
- **Page caches:** unchanged. `$page->clearCache()` still runs as before.
- **Deleting pages:** `PageObserver::deleting()` still blocks deleting a page linked from a menu item,
  so `deleted` will rarely find linked menus. The call is kept for linkable models that do not block
  deletion.
- **Project-level caches:** projects that cache rendered HTML containing menus (e.g. a cached footer
  view) are not covered by this change and need their own invalidation. This is documented in the
  README.

## Tests

`tests/Feature/MenuCacheTest.php`:

- Saving a page that is linked from a menu clears that menu's cache for all supported locales.
- A page linked from two menus clears both caches.
- Changing the slug, adding a slug in a new locale, or changing the title (with `use_model_title`)
  makes the menu render the new URL or label.
- Changing the slug of a grandparent updates the URLs of its child and grandchild in menus.
- Moving a page to another parent updates its URL in menus.
- The cache is cleared only after the transaction that saves the page commits.
- Saving a page that is not linked from any menu does not touch menu caches.
- Deleting a linked model that does not block deletion clears the caches of its menus.
- Saving a custom page model clears the caches of its menus, also when it is not in
  `menu.linkable_models`.
