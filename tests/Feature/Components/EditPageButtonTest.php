<?php

use Filament\FilamentServiceProvider;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use Statikbe\FilamentFlexibleContentBlockPages\Components\EditPageButton;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Page;

/**
 * List a panel in Filament's registry, as a panel provider would: Filament::registerPanel()
 * waits for a registry that is resolved already, and booting a panel needs Livewire, which
 * the package's test case does not load. Only the panel list matters here.
 */
function registerTestPanel(Panel $panel): void
{
    app(PanelRegistry::class)->panels[$panel->getId()] = $panel;
}

beforeEach(function () {
    // The package's test case loads no Filament panels: register its manager for the panel registry.
    $this->app->register(FilamentServiceProvider::class);
    $this->pageResource = FilamentFlexibleContentBlockPages::config()->getPageResource();
});

it('finds the panel that registers the page resource, not the default panel', function () {
    registerTestPanel(Panel::make()->id('admin')->default());
    registerTestPanel(Panel::make()->id('website')->resources([$this->pageResource]));

    expect(EditPageButton::panelFor($this->pageResource))->toBe('website');
});

it('finds no panel when none registers the page resource', function () {
    registerTestPanel(Panel::make()->id('admin')->default());

    expect(EditPageButton::panelFor($this->pageResource))->toBeNull();
});

it('builds no edit URL for a visitor who does not see the button', function () {
    // No panel registers the page resource: building its URL would throw.
    registerTestPanel(Panel::make()->id('admin')->default());

    $button = new EditPageButton(Page::factory()->create());

    expect($button->shouldRender())->toBeFalse()
        ->and($button->editUrl)->toBeNull();
});

it('does not render for an allowed user when no panel can link to the page', function () {
    registerTestPanel(Panel::make()->id('admin')->default());
    Gate::define('edit-page-button', fn () => true);
    config()->set('filament-flexible-content-block-pages.page_resource.'.Page::class.'.gates.edit_page_button', 'edit-page-button');
    $this->actingAs(new GenericUser(['id' => 1]));

    $button = new EditPageButton(Page::factory()->create());

    expect($button->shouldRender())->toBeFalse();
});

it('keeps an edit URL that is passed in', function () {
    $button = new EditPageButton(Page::factory()->create(), 'https://example.test/edit');

    expect($button->editUrl)->toBe('https://example.test/edit');
});
