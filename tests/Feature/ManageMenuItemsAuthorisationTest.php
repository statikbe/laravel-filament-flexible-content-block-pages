<?php

use Filament\Actions\Action;
use Filament\FilamentServiceProvider;
use Filament\Panel;
use Filament\PanelRegistry;
use Illuminate\Auth\GenericUser;
use Illuminate\Support\Facades\Gate;
use SolutionForest\FilamentTree\Actions\DeleteAction;
use SolutionForest\FilamentTree\Actions\EditAction;
use Statikbe\FilamentFlexibleContentBlockPages\Models\Menu;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Resources\MenuResource\Pages\ManageMenuItems;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AllowMenuUpdatePolicy
{
    public function update(GenericUser $user, Menu $menu): bool
    {
        return true;
    }
}

class DenyMenuUpdatePolicy
{
    public function update(GenericUser $user, Menu $menu): bool
    {
        return false;
    }
}

class AllowMenuItemPolicy
{
    public function create(GenericUser $user): bool
    {
        return true;
    }

    public function update(GenericUser $user, MenuItem $menuItem): bool
    {
        return true;
    }

    public function delete(GenericUser $user, MenuItem $menuItem): bool
    {
        return true;
    }

    public function reorder(GenericUser $user): bool
    {
        return true;
    }
}

class DenyMenuItemPolicy
{
    public function create(GenericUser $user): bool
    {
        return false;
    }

    public function update(GenericUser $user, MenuItem $menuItem): bool
    {
        return false;
    }

    public function delete(GenericUser $user, MenuItem $menuItem): bool
    {
        return false;
    }

    public function reorder(GenericUser $user): bool
    {
        return false;
    }
}

/**
 * The page as the tree package uses it, with its protected actions opened up.
 */
class TestableManageMenuItems extends ManageMenuItems
{
    public function createAction(): Action
    {
        return collect($this->getActions())->first(fn ($action) => $action->getName() === 'create')->livewire($this);
    }

    public function submitCreate(array $data): void
    {
        $action = $this->createAction();
        $action->evaluate($action->getActionFunction(), ['data' => $data]);
    }

    public function submitEdit(MenuItem $menuItem, array $data): void
    {
        $action = collect($this->getTreeActions())->first(fn ($action) => $action->getName() === 'edit');
        $action->evaluate($action->getActionFunction(), ['record' => $menuItem, 'data' => $data]);
    }

    public function editAction(MenuItem $menuItem): Action
    {
        return $this->configureEditAction(EditAction::make())->livewire($this)->record($menuItem);
    }

    public function deleteAction(MenuItem $menuItem): Action
    {
        return $this->configureDeleteAction(DeleteAction::make())->livewire($this)->record($menuItem);
    }
}

beforeEach(function () {
    // The package's test case loads no Filament panels, but Filament authorises through the panel's guard.
    $this->app->register(FilamentServiceProvider::class);
    app(PanelRegistry::class)->panels['admin'] = Panel::make()->id('admin')->default();

    $this->actingAs(new GenericUser(['id' => 1]));

    $this->menu = Menu::factory()->create();
    $this->first = MenuItem::factory()->forMenu($this->menu)->url('https://example.com/1')->create(['order' => 1]);
    $this->second = MenuItem::factory()->forMenu($this->menu)->url('https://example.com/2')->create(['order' => 2]);

    $this->page = new TestableManageMenuItems;
    $this->page->menu = $this->menu;
});

it('falls back to the permission to update the menu when menu items have no policy', function (string $menuPolicy, bool $allowed) {
    Gate::policy(Menu::class, $menuPolicy);

    expect($this->page->createAction()->isAuthorized())->toBe($allowed)
        ->and($this->page->editAction($this->first)->isAuthorized())->toBe($allowed)
        ->and($this->page->deleteAction($this->first)->isAuthorized())->toBe($allowed);
})->with([
    'may update the menu' => [AllowMenuUpdatePolicy::class, true],
    'may not update the menu' => [DenyMenuUpdatePolicy::class, false],
]);

it('lets a menu item policy decide over the menu policy', function (string $menuPolicy, string $menuItemPolicy, bool $allowed) {
    Gate::policy(Menu::class, $menuPolicy);
    Gate::policy(MenuItem::class, $menuItemPolicy);

    expect($this->page->createAction()->isAuthorized())->toBe($allowed)
        ->and($this->page->editAction($this->first)->isAuthorized())->toBe($allowed)
        ->and($this->page->deleteAction($this->first)->isAuthorized())->toBe($allowed);
})->with([
    'menu item policy allows' => [DenyMenuUpdatePolicy::class, AllowMenuItemPolicy::class, true],
    'menu item policy denies' => [AllowMenuUpdatePolicy::class, DenyMenuItemPolicy::class, false],
]);

it('refuses to reorder menu items without permission', function (string $menuPolicy, ?string $menuItemPolicy) {
    Gate::policy(Menu::class, $menuPolicy);
    if ($menuItemPolicy) {
        Gate::policy(MenuItem::class, $menuItemPolicy);
    }

    expect(fn () => $this->page->updateTree([['id' => $this->second->id], ['id' => $this->first->id]]))
        ->toThrow(fn (HttpException $exception) => expect($exception->getStatusCode())->toBe(403));

    expect($this->first->refresh()->order)->toBe(1)
        ->and($this->second->refresh()->order)->toBe(2);
})->with([
    'may not update the menu' => [DenyMenuUpdatePolicy::class, null],
    'menu item policy denies' => [AllowMenuUpdatePolicy::class, DenyMenuItemPolicy::class],
]);

it('reorders menu items with permission to update the menu', function () {
    Gate::policy(Menu::class, AllowMenuUpdatePolicy::class);
    $this->page->bootInteractWithTree();

    $this->page->updateTree([['id' => $this->second->id], ['id' => $this->first->id]]);

    expect($this->second->refresh()->order)->toBe(1)
        ->and($this->first->refresh()->order)->toBe(2);
});

describe('items of another menu', function () {
    beforeEach(function () {
        Gate::policy(Menu::class, AllowMenuUpdatePolicy::class);
        $this->otherMenu = Menu::factory()->create();
        $this->otherItem = MenuItem::factory()->forMenu($this->otherMenu)->url('https://example.com/other')->create();
        $this->page->bootInteractWithTree();
    });

    it('does not move an edited item to another menu or parent', function () {
        $this->page->submitEdit($this->first, [
            'label' => 'Changed',
            'url' => 'https://example.com/changed',
            'menu_id' => $this->otherMenu->id,
            'parent_id' => $this->otherItem->id,
        ]);

        $this->first->refresh();
        expect($this->first->label)->toBe('Changed')
            ->and($this->first->menu_id)->toBe($this->menu->id)
            ->and($this->first->parent_id)->toBe(MenuItem::defaultParentKey());
    });

    it('does not create an item under an item of another menu', function () {
        expect(fn () => $this->page->submitCreate([
            'link_type' => MenuItem::LINK_TYPE_URL,
            'label' => 'New',
            'url' => 'https://example.com/new',
            'parent_id' => $this->otherItem->id,
        ]))->toThrow(HttpException::class);

        expect(MenuItem::query()->count())->toBe(3);
    });

    it('creates an item under an item of the same menu', function () {
        $this->page->submitCreate([
            'link_type' => MenuItem::LINK_TYPE_URL,
            'label' => 'New',
            'url' => 'https://example.com/new',
            'parent_id' => $this->first->id,
        ]);

        expect(MenuItem::query()->where('parent_id', $this->first->id)->where('menu_id', $this->menu->id)->count())->toBe(1);
    });

    it('does not nest items under an item of another menu', function () {
        expect(fn () => $this->page->updateTree([
            ['id' => $this->second->id],
            ['id' => $this->otherItem->id, 'children' => [['id' => $this->first->id]]],
        ]))->toThrow(HttpException::class);

        expect($this->first->refresh()->parent_id)->toBe(MenuItem::defaultParentKey())
            ->and($this->second->refresh()->order)->toBe(2);
    });
});
