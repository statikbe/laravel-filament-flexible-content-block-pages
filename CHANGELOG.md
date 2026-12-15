# Changelog

All notable changes to `laravel-filament-flexible-content-block-pages` will be documented in this file.

## v4.5.2 - 2026-12-15

### What's Changed

* Fix menus crashing on linked models without parent relation by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/40

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.5.1...4.5.2

## v4.5.1 - 2026-12-15

### What's Changed

* Clear menu caches when a linked model changes by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/39

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.5.0...4.5.1

## v4.5.0 - 2026-12-14

### What's Changed

* Fix long menu item descriptions overflowing the tree row by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/35
* Authorise menu item actions through the menu by default by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/37
* Keep menu items within their own menu by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/38
* Fix PHPStan errors on tree page actions with filament-tree 4.0.3 by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/36

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.4.2...4.5.0

## v4.4.2 - 2026-12-08

### What's Changed

* Fix edit page button URL outside the page resource's panel by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/34

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.4.1...4.4.2

## v4.4.1 - 2026-11-30

### What's Changed

* Fix localised home page URL and double slash in default locale by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/33

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.4.0...4.4.1

## v4.4.0 - 2026-11-30

### What's Changed

* Bump stefanzweifel/changelog-updater-action from 1.12.0 to 1.13.3 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/31
* Add noindex and nofollow toggles to pages by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/32

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.3.1...4.4.0

## Unreleased

- Add "Hide from search engines" (`noindex`) and "Don't follow links on this page" (`nofollow`) toggles to the page SEO tab. They render the robots meta tag; noindexed pages stay in the sitemap.
- Require `statikbe/laravel-filament-flexible-content-blocks` ^4.4.1.
- New migration `add_seo_robots_to_filament_flexible_content_block_pages_table` adds the `seo_noindex` and `seo_nofollow` columns to the pages table.

**Upgrading:** publish and run the new migration. Already published migrations are skipped.

```bash
php artisan vendor:publish --tag="filament-flexible-content-block-pages-migrations"
php artisan migrate






```
Without the migration, saving a page in Filament fails with an unknown column error. The website itself keeps working: missing robots columns count as off.

## v4.3.1 - 2026-11-17

### What's Changed

* Fix PHP requirement: allow laravel-sitemap v7 on PHP 8.3 by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/30
* drop support for PHP 8.2 due to dependencies

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.3.0...4.3.1

## v4.3.0 - 2026-11-16

- Require `statikbe/laravel-filament-flexible-content-blocks` ^4.3, which adds support for `spatie/laravel-sluggable` v4, v5 and v6. See the [blocks package v4.3 upgrade notes](https://github.com/statikbe/laravel-filament-flexible-content-blocks/blob/main/UPGRADE.md#v43) for the impact on your own models.
- Register the sluggable service provider in the test case, which sluggable v4+ needs for its action config.

## v4.2.2 - 2026-09-18

Improve boost skills

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.2.1...4.2.2

## v4.2.1 - 2026-09-18

Add general boost guideline
Add 2 more boost skills:

- add flexible page linkable model
- setup flexible pages package

## v4.2.0 - 2026-09-18

add Boost skill for adding settings fields, and fix settings extension issues

Adds resources/boost/skills/add-flexible-pages-setting so Laravel Boost can guide agents through adding a CMS setting field, and fixes the issues found while documenting that path:

- Settings::setting() returns string|int|float|bool|array|null, so cast columns (integer, array) keep their type instead of hitting the string|bool|null hint.
- Settings::setting() resolves translations with isTranslatableAttribute() instead of is_array(), so a non-translatable array setting is no longer mistaken for a translation set.
- Settings::setting() honours its $locale argument. Spatie resolves translatable attributes to the current app locale, so setting($field, 'fr') returned the current locale's value and cached it under the 'fr' key.
- Add Settings::registerExtraMediaCollections() so extending models add media collections without dropping the package's own via a missing parent:: call.
- Add SettingsMediaObserver to flush the settings cache when settings media is saved or deleted. Filament's media upload field is dehydrated(false), so a media-only save leaves the model clean, fires no updated event, and left cached image URLs stale forever.
- Fix the settings extension docs: the getExtraFormTabs() example lived on the resource, while the method is public static on SettingsFormSchema, so the documented fields never appeared.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.6...4.2.0

## v4.1.6 - 2026-07-29

- fix hardcoded references to PageResource: use the configured resource so it can be extended.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.5...4.1.6

## v4.1.5 - 2026-07-29

- Fix wrapper section width of forms to full page width
- Fix page routes as fallback urls so they do not collide with more precise routes and route ordering
- Fix phpstan errors

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.4...4.1.5

## v4.1.4 - 2026-07-22

* Fix security repo warning from plumbphp
* Fix PublishedColumn sorting

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.3...4.1.4

## v4.1.3 - 2026-07-17

- Make the page edit button re-usable for other models than Page.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.2...4.1.3

## v4.1.2 - 2026-07-17

### What's Changed

* Fix abort if unpublished gate check: the permission to view unpublished pages was not fetched correctly from config.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.1...4.1.2

## v4.1.1 - 2026-07-16

### What's Changed

* New edit page button to set on a frontend rendered page to navigate quickly to the Filament edit page by @bverbist in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/23
* Bump dependabot/fetch-metadata from 3.0.0 to 3.1.0 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/22
* Bump actions/checkout from 6 to 7 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/24

### New Contributors

* @bverbist made their first contribution in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/23

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.1.0...4.1.1

## v4.1.0 - 2026-04-13

### What's Changed

* Laravel 13 support by @vanneszias in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/19
* filament-tree upgrade to v4 by @vanneszias in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/20
* Bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/17
* feat: add Laravel 13 compatibility by @vanneszias in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/18

### New Contributors

* @vanneszias made their first contribution in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/18

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.5...4.1.0

## v4.0.5 - 2026-03-18

### What's Changed

* Bump ramsey/composer-install from 3 to 4 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/16
* Fix incorrect order to drop tables in tags table migration by @ferdbold in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/15

### New Contributors

* @ferdbold made their first contribution in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/15

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.4...4.0.5

## v4.0.4 - 2026-03-06

* Redirect to child url by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/14
* Add more checks on page controller to validate if hierarchical pages are published, so the parent slug is not leaked.
* Fix phpstan errors in menu item.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.3...4.0.4

## v3.1.3 - 2026-03-06

### What's Changed

* Redirect to child url by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/14
* Add more checks on page controller to validate if hierarchical pages are published, so the parent slug is not leaked.
* Fix phpstan errors in menu item.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.1.2...3.1.3

## v3.1.2 - 2026-02-24

* Fix page getUrl cache key to make it translatable.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.1.0...3.1.2

## v3.1.1 - 2026-02-24

* Fix page getUrl cache key to make it translatable.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.3...3.1.1

## v4.0.3 - 2026-02-24

* Fix page getUrl cache key to make it translatable.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.2...4.0.3

## 3.1.0 - 2026-02-23

* Add configurable rich text editor

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.0.1...3.1.0

## 3.0.2 - 2026-02-19

- Add conditional cache tag support: uses native `Cache::tags()` when the driver supports it (Redis, Memcached), falls back to manual key-index tracking otherwise.
- Route all `Page` model cache calls through `TaggableCache` for driver-agnostic caching.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.0.1...3.0.2

## 4.0.2 - 2026-02-19

- Add conditional cache tag support: uses native `Cache::tags()` when the driver supports it (Redis, Memcached), falls back to manual key-index tracking otherwise.
- Route all `Page` model cache calls through `TaggableCache` for driver-agnostic caching.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.1...4.0.2

## 4.0.1 - 2026-02-18

### What's Changed

* Use new getters from blocks package to include the parameters replacer for title, intro and seo fields of a page.
* Improve menu resource by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/13
* Fix lazy loading violation on page tree and add canonical URL redirects by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/12

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/4.0.0...4.0.1

## v3.0.1 - 2026-02-18

- Use new getters from blocks package to include the parameters replacer in title, intro & seo fields of the page

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.0.0...3.0.1

## v4.0.0 - 2026-02-12

- Filament v4 & v5 compatibility

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/3.0.0...4.0.0

## v3.0.0 - 2026-02-12

- Bump semver to match Filament versions

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.21...3.0.0

## 0.2.22 - 2026-02-09

- Add page caching for urls and models based on page code.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.21...0.2.22

## v0.2.20 - 2026-02-05

### What's Changed

* View page action on edit page by @lukasdewijn in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/10
* Code filter and code columns added to page table

### New Contributors

* @lukasdewijn made their first contribution in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/10

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.19...0.2.20

## v0.2.19 - 2026-02-04

* Fix menu seeder to use the correct morph class from the configured page model for menu items with page link

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.18...0.2.19

## v0.2.18 - 2026-02-03

* Fix bug in configurable page and tag models with the controllers. The route binding now maps to the configured model.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.17...0.2.18

## v0.2.17 - 2026-01-22

- Fix undeletable pages in bulk delete
- Fix SEO description so that when it is not available, the intro is shown in meta tags.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.16...0.2.17

## v0.2.16 - 2026-01-22

- Add initial support for video url embed in hero + make it configurable. View template is not final yet.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.15...0.2.16

## v0.2.15 - 2026-01-21

- Improve a11y aria labels in menu title.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.14...0.2.15

## v0.2.14 - 2026-01-21

### What's Changed

* Fix bug where SEO title of home page does not have a suffix.
* Bump dependabot/fetch-metadata from 2.4.0 to 2.5.0 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/9

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.13...0.2.14

## v0.2.13 - 2026-01-04

### What's Changed

* Fix null pointer error in tag resource.
* Bump actions/checkout from 5 to 6 by @dependabot[bot] in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/8

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.12...0.2.13

## v0.2.12 - 2025-11-20

- Fix page resource table: make it searchable again

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.11...0.2.12

## v0.2.11 - 2025-11-20

Fix bug with translatable urls of menu items.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.10...0.2.11

## v0.2.10 - 2025-11-20

- fix menu seeder bug.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.9...0.2.10

## v0.2.9 - 2025-11-17

- add code column to page table, default hidden
- add code to table search

## v0.2.8 - 2025-11-17

### What's Changed

* Add title to menu to display above the menu on the website. by @sten in https://github.com/statikbe/laravel-filament-flexible-content-block-pages/pull/7
* Make url of menu item translatable

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.7...0.2.8

## v0.2.7 - 2025-10-21

- Fix phpstan errors
- Fix default data seeder options bug

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/compare/0.2.6...0.2.7

## v0.2.6 - 2025-10-21

- You can now disable the home page route in config, to implement a custom home page.

## v0.2.5 - 2025-10-20

- Add options to default seeder command.

## v0.2.4 - 2025-10-17

- Add configurable gate for previewing unpublished pages

## v0.2.3 - 2025-10-16

- Fix bug in parent pages
- Fix version numbering of flexible blocks package

## v0.2.2 - 2025-10-14

Fix bug with disabled page hierarchy on page tree action

## v0.2.1 - 2025-10-02

Fix lazy loading exception in menu item observer to clear menu cache.

## v0.2.0 - 2025-10-02

Add menu caching
Fix language switch component to make the home page work

## v0.1.1 - 2025-09-30

Fix eager loading of menu items with linkable model: the parent relationships need to be eager loaded to get the url.

## v0.1.0 - 2025-09-29

Initial version.

**Full Changelog**: https://github.com/statikbe/laravel-filament-flexible-content-block-pages/commits/0.1.0
