# Spec: SEO noindex and nofollow on pages

Status: implemented (branch `feature/seo-noindex-nofollow`)
Depends on: `statikbe/laravel-filament-flexible-content-blocks` **v4.4.0** (released 2026-11-30), see
its `documentation/specs/seo-noindex-nofollow.md`. That release provides:

- contract `Models\Contracts\HasSEORobotsAttributes` (`isSEONoIndex()`, `isSEONoFollow()`,
  `getSEORobots(): ?string`)
- trait `Models\Concerns\HasSEORobotsAttributesTrait` (merges fillable and `boolean` casts for
  `seo_noindex` / `seo_nofollow`; `getSEORobots()` returns `noindex`, `nofollow`,
  `noindex, nofollow` or `null`)
- form fields `SEONoIndexField` / `SEONoFollowField` and the opt-in parameter
  `SEOFields::create(int $columns = 1, bool $translatableImage = false, bool $robots = false)`,
  plus `SEOFields::createRobotsFields()` for custom layouts
- the labels and helper texts in en, nl and fr

This package therefore needs no new translations and no new form field classes.

## Goal

Editors can switch on "Hide from search engines" (`noindex`) and "Don't follow links on this page"
(`nofollow`) per page in the SEO tab. The page then renders
`<meta name="robots" content="noindex, nofollow">` (or only the value that is switched on).

## Non-goals

- Removing noindexed pages from the sitemap. Decided out of scope: a noindexed page stays in the
  sitemap until a separate change handles that.
- Robots fields on tags. `SeoTagController` builds its own SEO (`setupSEO()`) and does not call
  `setBasicSEO()`, so tag pages are not touched by this change.
- Per-locale values. One setting applies to all translations of the page.

## Dependency

`composer.json`: raise `statikbe/laravel-filament-flexible-content-blocks` from `^4.3` to `^4.4.1` (v4.4.0 adds the fields, v4.4.1 makes missing columns safe in strict mode),
then `composer update statikbe/laravel-filament-flexible-content-blocks`.

## Migration

Existing installs already ran `create_filament_flexible_content_block_pages_table`, so the columns
come in a **new** migration. Don't add them to the create stub: a fresh install runs both
migrations, and the add migration would fail on duplicate columns.

- New stub `database/migrations/add_seo_robots_to_filament_flexible_content_block_pages_table.php.stub`.
- Register it in `hasMigrations([...])` in `FilamentFlexibleContentBlockPagesServiceProvider`, as
  the last entry (after `create_filament_flexible_content_block_menu_items_table`).
- Resolve the table through `FilamentFlexibleContentBlockPages::config()->getPagesTable()`, as the
  create stub does.
- `up()`: `boolean('seo_noindex')->default(false)->after('seo_keywords')` and
  `boolean('seo_nofollow')->default(false)->after('seo_noindex')`.
- `down()`: `dropColumn(['seo_noindex', 'seo_nofollow'])`.
- Tests: add both columns to `tests/database/migrations/0001_01_01_000002_create_pages_table.php`
  after `seo_keywords` (the test schema is not upgraded, so it goes straight into the create migration).

Re-publishing is safe for existing installs: `spatie/laravel-package-tools` reuses the filename of a
migration that is already published, and `vendor:publish` skips existing files without `--force`.
Only the new migration gets copied.

## Model

`Models\Page` implements `HasSEORobotsAttributes` and uses `HasSEORobotsAttributesTrait`. `Page`
declares `$fillable = ['is_undeletable']`; the trait's `initialize...()` merges its fields into
that, so no change to `$fillable` or `$casts` is needed.

Projects that extend `Page` get this automatically and only need to run the migration. Projects
with their own page model that does not extend `Page` have to add the contract, the trait and the
columns themselves (document this, see below).

## Filament form

`Resources\PageResource\Schemas\PageFormSchema` (line 82): change `SEOFields::create(1, true)` to
`SEOFields::create(1, true, robots: true)`.

## Frontend

`Http\Controllers\Concerns\HasBasicSeoSupport::setBasicSEO()` is used by `PageController::renderPage()`
and by project controllers that extend `AbstractSeoPageController`. It ends with
`$this->setSEORobots($page)`, a new protected method:

```php
protected function setSEORobots(object $model): void
{
    if ($model instanceof HasSEORobotsAttributes && $robots = $model->getSEORobots()) {
        SEOMeta::setRobots($robots);
    }
}
```

- Use an `instanceof` check, not a change to the method's intersection type, so project models
  without the contract keep working with `setBasicSEO()`.
- It is a separate method with an `object` parameter because PHPStan reports the `instanceof` as
  always false against the `object{...}` shape in `setBasicSEO()`'s PHPDoc. It also gives projects
  one method to override, and to call for their own models.
- When `getSEORobots()` returns `null`, don't call `setRobots()`, so the SEOTools default from
  the project's config (`seotools.meta.defaults.robots`, `false` by default) still applies.
- `PageController::abortIfUnpublished()` keeps setting `noindex` for unpublished pages. It runs
  before `setBasicSEO()` and aborts with 410, so the two never conflict. Users who may preview
  unpublished pages get the page's own robots value.

## Tests (Pest)

`tests/Feature/PageControllerTest.php`, calling `setBasicSEO()` through an anonymous
`AbstractSeoPageController` subclass and checking the HTML from `SEOMeta::generate()`. A full HTTP
render is not possible in testbench without setting up the Filament panel and Vite for the layout.

- A page with `seo_noindex = true` renders `<meta name="robots" content="noindex">`.
- A page with only `seo_nofollow = true` renders `content="nofollow"`.
- A page with both flags renders `content="noindex, nofollow"`.
- A page with neither flag renders no robots meta tag.
- A page with neither flag keeps the configured `seotools.meta.defaults.robots` value.

`tests/TestCase.php` registers `SEOToolsServiceProvider`, which the SEO tests need.

`tests/Feature/PageTest.php`:

- `seo_noindex` and `seo_nofollow` are mass-assignable on `Page` and cast to `bool`.

`tests/Feature/SeoTagControllerTest.php`: no new test needed (the controller is untouched). The
existing tests must stay green.

No Livewire form test: the suite has none today, and the blocks package tests that
`SEOFields::create(robots: true)` contains the toggles.

`database/factories/PageFactory.php`: add `'seo_noindex' => false` and `'seo_nofollow' => false`.
`tests/Fixtures/CustomPageFactory` extends it and needs no change.

## When the migration has not run

Checked by dropping both columns in a throwaway test:

| Scenario | Result |
|---|---|
| Frontend render, default Eloquent settings | Works. No robots tag. |
| Frontend render with `Model::preventAccessingMissingAttributes()` / `shouldBeStrict()` | With blocks v4.4.0: **breaks**, `MissingAttributeException` from `(bool) $this->seo_noindex` in `HasSEORobotsAttributesTrait`, so every page returns 500. Fixed in blocks **v4.4.1**: the trait reads the raw attributes, so a missing column counts as off. |
| Opening the Filament edit form | Works: Filament fills the form from `attributesToArray()`, which does not throw. |
| Saving a page in Filament (create or edit) | **Breaks**: `no such column: seo_noindex`, because the toggles are always dehydrated. |
| `flexible-content-block-pages:seed`, creating pages in code | Works: the trait sets no default attributes. |
| Route binding, sitemap, search | Works. |

So the migration is a required upgrade step for the admin, documented in the CHANGELOG. Require
blocks `^4.4.1` once it is released, so the website itself never breaks.

## Documentation

- README, "SEO Tab" bullet in the page features section: mention the two toggles, that they render
  the robots meta tag, and that noindexed pages stay in the sitemap.
- `documentation/extending-and-customisation.md`, new section "Robots meta tag (noindex / nofollow)":
  for a custom page model that does not extend `Page`, add `HasSEORobotsAttributes` +
  `HasSEORobotsAttributesTrait` and the two columns; other models call `setSEORobots()`.
- CHANGELOG / release notes for **v4.4.0** (minor: new feature, needs a migration):
  - requires `statikbe/laravel-filament-flexible-content-blocks` ^4.4.1
  - upgrade steps:
    ```bash
    php artisan vendor:publish --tag="filament-flexible-content-block-pages-migrations"
    php artisan migrate
    ```
  - what breaks without the migration (see above).

## Checklist

1. Bump the blocks package constraint to `^4.4.1` (after that release) and update the lock file.
2. Add the migration stub and register it; add the columns to the test migration.
3. Add the contract and trait to `Page`.
4. Enable `robots: true` in `PageFormSchema`.
5. Set the robots meta in `setBasicSEO()`.
6. Factory defaults and tests.
7. README, extending docs, CHANGELOG.
8. `composer test`, `composer analyse`, `composer format`.
