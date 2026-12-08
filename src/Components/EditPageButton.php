<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Components;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Component;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\FilamentFlexibleContentBlockPagesServiceProvider;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Page;

class EditPageButton extends Component
{
    /**
     * The edit page URL: as passed in, or built once the button is known to
     * render (on the panel that registers the page resource).
     */
    public ?string $editUrl;

    public function __construct(
        public ?Page $page,
        ?string $editUrl = null,
    ) {
        $this->editUrl = $editUrl;
    }

    public function shouldRender(): bool
    {
        $user = Auth::user();

        if (! $user) {
            return false;
        }

        if (! FilamentFlexibleContentBlockPages::config()->isEditPageButtonEnabled($this->page::class)) {
            return false;
        }

        $gate = FilamentFlexibleContentBlockPages::config()->getEditPageButtonGate($this->page::class);

        if (! $gate) {
            return false;
        }

        if (! Gate::allows($gate, $this->page)) {
            return false;
        }

        // Only now: building the URL needs a panel that serves the page resource.
        $this->editUrl ??= $this->resolveEditUrl();

        return $this->editUrl !== null;
    }

    /**
     * The id of the panel that registers the given resource, or null when no
     * panel does. On the website there is no current panel, and the default
     * one need not serve the page resource (the package's own panel usually
     * does), so the resource's URL must name its panel.
     *
     * @param  class-string<resource>  $resource
     */
    public static function panelFor(string $resource): ?string
    {
        foreach (Filament::getPanels() as $panel) {
            if (in_array($resource, $panel->getResources(), true)) {
                return $panel->getId();
            }
        }

        return null;
    }

    protected function resolveEditUrl(): ?string
    {
        /** @var class-string<resource> $pageResource */
        $pageResource = FilamentFlexibleContentBlockPages::config()->getPageResource();
        $panel = static::panelFor($pageResource);

        if ($panel === null) {
            return null;
        }

        return $pageResource::getUrl('edit', ['record' => $this->page], panel: $panel);
    }

    public function render()
    {
        $theme = FilamentFlexibleContentBlockPages::config()->getTheme();
        $package = FilamentFlexibleContentBlockPagesServiceProvider::PACKAGE_PREFIX;
        $template = "{$package}::{$theme}.components.edit-page-button";

        if (view()->exists($template)) {
            return view($template);
        }

        /** @var view-string $fallbackTemplate */
        $fallbackTemplate = "{$package}::tailwind.components.edit-page-button";

        return view($fallbackTemplate);
    }
}
