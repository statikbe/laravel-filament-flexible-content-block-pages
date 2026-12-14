<?php

namespace Statikbe\FilamentFlexibleContentBlockPages\Resources\MenuResource\Pages;

use Exception;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Support\Contracts\ScalableIcon;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use SolutionForest\FilamentTree\Actions\DeleteAction;
use SolutionForest\FilamentTree\Actions\EditAction;
use SolutionForest\FilamentTree\Concern\TreeRecords\Translatable;
use SolutionForest\FilamentTree\Resources\Pages\TreePage;
use SolutionForest\FilamentTree\Support\Utils;
use Statikbe\FilamentFlexibleContentBlockPages\Facades\FilamentFlexibleContentBlockPages;
use Statikbe\FilamentFlexibleContentBlockPages\Form\Forms\MenuItemForm;
use Statikbe\FilamentFlexibleContentBlockPages\Models\MenuItem;
use Statikbe\FilamentFlexibleContentBlockPages\Resources\MenuResource;
use Statikbe\FilamentFlexibleContentBlocks\Filament\Actions\FlexibleLocaleSwitcher;

class ManageMenuItems extends TreePage
{
    use Translatable;

    protected static string $resource = MenuResource::class;

    protected static int $modelMaxDepth;

    public mixed $menu;

    public function mount(): void
    {
        $menuModelClass = MenuResource::getModel();
        $recordId = request()->route('record');
        $this->menu = app($menuModelClass)
            ->query()
            ->with('menuItems.linkable')
            ->findOrFail($recordId);
    }

    public function getModel(): string
    {
        return FilamentFlexibleContentBlockPages::config()->getMenuItemModel()::class;
    }

    protected function getTreeQuery(): Builder
    {
        return $this->getModel()::query()->where('menu_id', $this->menu->getKey());
    }

    public function getTitle(): string
    {
        return flexiblePagesTrans('menu_items.manage.title', [
            'menu' => $this->menu->name ?? 'Menu',
        ]);
    }

    public function getBreadcrumb(): string
    {
        return flexiblePagesTrans('menu_items.manage.breadcrumb');
    }

    /**
     * Add an extra breadcrumb to the edit page of the menu.
     * {@inheritDoc}
     */
    public function getBreadcrumbs(): array
    {
        $breadcrumbs = collect(parent::getBreadcrumbs());

        $breadcrumbs->pop();
        $breadcrumbs->put(MenuResource::getUrl('edit', ['record' => $this->menu->getKey()]), $this->menu->name ?? 'Menu');
        $breadcrumbs->push(static::getBreadcrumb());

        return $breadcrumbs->toArray();
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getActions(): array
    {
        return [
            FlexibleLocaleSwitcher::make(),
            Action::make('edit_menu')
                ->label(flexiblePagesTrans('menu_items.actions.edit_menu'))
                ->icon(Heroicon::PencilSquare)
                ->color('gray')
                ->url(fn () => MenuResource::getUrl('edit', ['record' => $this->menu])),
            CreateAction::make()
                ->label(flexiblePagesTrans('menu_items.tree.add_item'))
                ->schema($this->getFormSchema())
                ->icon(Heroicon::Plus)
                ->authorize(fn (): bool => $this->canManageMenuItem('create'))
                ->fillForm(fn ($arguments) => [
                    'menu_id' => $this->menu->getKey(),
                    'parent_id' => $arguments['parent_id'] ?? Utils::defaultParentId(),
                    'is_visible' => true,
                    'target' => '_self',
                ])
                ->action(function (array $data): void {
                    // The parent comes from a hidden field, which the browser can change:
                    $parentId = (int) ($data['parent_id'] ?? Utils::defaultParentId());
                    if ($parentId !== (int) Utils::defaultParentId()) {
                        $this->abortUnlessInMenu([$parentId]);
                    }

                    $menuItem = FilamentFlexibleContentBlockPages::config()->getMenuItemModel();
                    $menuItem->fill($data);
                    $menuItem->menu_id = $this->menu->getKey();
                    $menuItem->parent_id = $parentId;
                    $menuItem->save();
                }),
        ];
    }

    protected function getTreeActions(): array
    {
        return [
            EditAction::make()
                ->fillForm(function (MenuItem $record): array {
                    $data = [
                        ...$record->toArray(),
                        'menu_id' => $this->menu->getKey(),
                    ];

                    // handle translatable fields:
                    $data['label'] = $record->getTranslation('label', $this->getActiveLocale());
                    $data['url'] = $record->getRawOriginal('url')
                        ? $record->getTranslation('url', $this->getActiveLocale())
                        : null;

                    return $data;
                })
                ->action(function (MenuItem $record, array $data): void {
                    // The position in the tree is only changed by updateTree(), not by these hidden fields:
                    $record->fill(Arr::except($data, ['menu_id', 'parent_id', 'order']));

                    // Ensure translatable fields are reset to null when omitted from the form:
                    $record->label = $data['label'] ?? null;
                    $record->url = $data['url'] ?? null;

                    $record->save();
                }),
            DeleteAction::make(),
        ];
    }

    protected function configureEditAction(EditAction $action): EditAction
    {
        return parent::configureEditAction($action)
            ->authorize(fn (MenuItem $record): bool => $this->canManageMenuItem('update', $record));
    }

    protected function configureDeleteAction(DeleteAction $action): DeleteAction
    {
        return parent::configureDeleteAction($action)
            ->authorize(fn (MenuItem $record): bool => $this->canManageMenuItem('delete', $record));
    }

    /**
     * Save the order and nesting of the tree. The tree package does not authorise this itself.
     * {@inheritDoc}
     */
    public function updateTree(?array $list = null): array
    {
        abort_unless($this->canManageMenuItem('reorder'), 403);
        $this->abortUnlessInMenu($this->getTreeItemIds($list ?? []));

        return parent::updateTree($list);
    }

    /**
     * @param  array<int, array{id: int|string, children?: array<mixed>}>  $items
     * @return array<int, int|string>
     */
    protected function getTreeItemIds(array $items): array
    {
        return collect($items)
            ->flatMap(fn (array $item): array => [$item['id'], ...$this->getTreeItemIds($item['children'] ?? [])])
            ->all();
    }

    /**
     * Refuse ids of items that are not in this menu, so items cannot be nested under an item of another menu.
     *
     * @param  array<int, int|string>  $menuItemIds
     */
    protected function abortUnlessInMenu(array $menuItemIds): void
    {
        $menuItemIds = array_unique($menuItemIds);

        abort_unless($this->getTreeQuery()->whereKey($menuItemIds)->count() === count($menuItemIds), 422);
    }

    /**
     * A policy for the menu item model decides when the project has one with this ability.
     * Otherwise menu items are treated as part of their menu: who may update the menu, may manage its items.
     */
    protected function canManageMenuItem(string $ability, ?MenuItem $menuItem = null): bool
    {
        $subject = $menuItem ?? $this->getModel();
        $policy = Gate::getPolicyFor($subject);

        if ($policy && method_exists($policy, $ability)) {
            return Gate::forUser(Filament::auth()->user())->allows($ability, $subject);
        }

        return static::getResource()::canEdit($this->menu);
    }

    protected function getTreeRecords()
    {
        return static::getModel()::where('menu_id', $this->menu->getKey())
            ->with('linkable')
            ->orderBy('order')
            ->get();
    }

    public function getTreeRecordTitle(?Model $record = null): string
    {
        if (! $record) {
            return '';
        }

        /** @var MenuItem $record */
        $locale = $this->getActiveLocale();

        return $record->getDisplayLabel($locale);
    }

    public function getTreeRecordDescription(?Model $record = null): string|HtmlString|null
    {
        if (! $record) {
            return null;
        }

        /** @var MenuItem $record */
        $description = $this->getMenuItemTypeDescription($record);

        // Return a plain string: the tree view only truncates (and sanitizes) string descriptions,
        // an HtmlString is printed as is and wraps out of the fixed-height row.
        return '→ '.$description;
    }

    protected function getMenuItemTypeDescription(MenuItem $record): string
    {
        if ($record->linkable_type && $record->linkable) {
            // Get model label from Filament resource if available
            $modelLabel = $this->getModelLabelFromResource($record->linkable::class);

            return flexiblePagesTrans('menu_items.tree.linked_to').' '.$modelLabel;
        } elseif ($record->url) {
            return flexiblePagesTrans('menu_items.tree.external_url').': '.$record->url;
        } elseif ($record->route) {
            // Show route URL instead of route name
            $routeUrl = $this->getRouteUrl($record->route);

            return flexiblePagesTrans('menu_items.tree.route').': '.($routeUrl ?: $record->route);
        } else {
            return flexiblePagesTrans('menu_items.tree.no_link');
        }
    }

    protected function getModelLabelFromResource(string $modelClass): string
    {
        $resourceClass = FilamentFlexibleContentBlockPages::getModelResource($modelClass);

        if ($resourceClass) {
            try {
                return $resourceClass::getModelLabel();
            } catch (Exception $e) {
                // Fallback to class basename if resource method fails
            }
        }

        return class_basename($modelClass);
    }

    protected function getModelIconFromResource(string $modelClass): ?string
    {
        $resourceClass = FilamentFlexibleContentBlockPages::getModelResource($modelClass);

        if ($resourceClass) {
            try {
                $icon = $resourceClass::getNavigationIcon();
                if ($icon instanceof ScalableIcon) {
                    return $icon->getIconForSize(IconSize::Medium);
                }

                return is_string($icon) ? $icon : null;
            } catch (Exception $e) {
                // Fallback to null if resource method fails
            }
        }

        return null;
    }

    protected function getRouteUrl(string $routeName): ?string
    {
        try {
            return route($routeName);
        } catch (Exception $e) {
            return null;
        }
    }

    public function getTreeRecordIcon(?Model $record = null): ?string
    {
        if (! $record) {
            return null;
        }

        /** @var MenuItem $record */

        // If not visible, show eye-slash icon
        if (! $record->is_visible) {
            return 'heroicon-o-eye-slash';
        }

        // Return appropriate icon based on type
        if ($record->linkable_type && $record->linkable) {
            return $this->getModelIconFromResource($record->linkable::class) ?: 'heroicon-o-link';
        }

        if ($record->url) {
            return 'heroicon-o-link';
        }

        if ($record->route) {
            return 'heroicon-o-command-line';
        }

        return 'heroicon-o-bars-3';
    }

    protected function getFormSchema(): array
    {
        return MenuItemForm::getSchema();
    }

    public static function getMaxDepth(): int
    {
        if (! isset(static::$modelMaxDepth)) {
            // Since this is static, we need to get the menu from the current request
            $recordId = request()->route('record');
            if ($recordId) {
                $menuModelClass = MenuResource::getModel();
                $menu = app($menuModelClass)->find($recordId);
                if ($menu) {
                    return $menu->getEffectiveMaxDepth();
                }
            }

            // Fallback to global config if we can't determine the menu
            static::$modelMaxDepth = FilamentFlexibleContentBlockPages::config()->getMenuMaxDepth();
        }

        return static::$modelMaxDepth;
    }
}
