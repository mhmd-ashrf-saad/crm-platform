<?php

namespace Webkul\Core;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Webkul\Core\Menu\MenuItem;
use Webkul\Core\Repositories\CoreConfigRepository;

class Menu
{
    /**
     * Menu items.
     */
    private array $items = [];

    /**
     * Config menu.
     */
    private array $configMenu = [];

    /**
     * Contains current item key.
     */
    private string $currentKey = '';

    /**
     * Per-request cache of the custom menu names configured under
     * `general.settings.menu`, keyed by menu key. Labels are read many times
     * per page (sidebar, breadcrumbs, page title), so the whole group is
     * loaded once instead of querying per key.
     */
    private ?array $configuredNames = null;

    /**
     * Menu area for admin.
     */
    const ADMIN = 'admin';

    /**
     * Menu area for customer.
     */
    const CUSTOMER = 'customer';

    /**
     * Create a new Menu instance.
     *
     * @return void
     */
    public function __construct(protected CoreConfigRepository $coreConfigRepository) {}

    /**
     * Add a new menu item.
     */
    public function addItem(MenuItem $menuItem): void
    {
        $this->items[] = $menuItem;
    }

    /**
     * Get all menu items.
     */
    public function getItems(?string $area = null, string $key = ''): Collection
    {
        if (! $area) {
            throw new \Exception('Area must be provided to get menu items.');
        }

        $configMenu = collect(config("menu.$area"))->map(function ($item) {
            return Arr::except([
                ...$item,
                'url' => route($item['route'], $item['params'] ?? []),
            ], ['params']);
        });

        switch ($area) {
            case self::ADMIN:
                $this->configMenu = $configMenu
                    ->filter(fn ($item) => bouncer()->hasPermission($item['key']))
                    ->toArray();
                break;

            default:
                $this->configMenu = $configMenu->toArray();

                break;
        }

        /**
         * The menu is rebuilt on every call. It depends on both the requested $area and the acting
         * user's permissions, so the previous process-wide cache — a `static` keyed on neither —
         * served the first caller's menu to every later caller, leaking items across users and
         * ignoring the area. `addItem()` appends, so the accumulator is reset before building to
         * avoid duplicating entries across calls.
         */
        $this->items = [];

        $this->prepareMenuItems();

        return collect($this->items)->sortBy(fn ($item) => $item->getPosition());
    }

    /**
     * Get admin menu by key or keys.
     */
    public function getAdminMenuByKey(array|string $keys): mixed
    {
        $items = $this->getItems('admin');

        $keysArray = (array) $keys;

        $filteredItems = $items->filter(fn ($item) => in_array($item->getKey(), $keysArray));

        return is_array($keys) ? $filteredItems : $filteredItems->first();
    }

    /**
     * Resolve the display label for a menu key.
     *
     * Honours the rename configured under `general.settings.menu`, falling back
     * to the given translation key when no custom name has been set. Every
     * surface that shows a menu label must go through here so a rename applies
     * consistently, not just in the sidebar.
     */
    public function getLabel(string $key, ?string $fallbackTransKey = null): string
    {
        if ($this->configuredNames === null) {
            $this->configuredNames = $this->loadConfiguredNames();
        }

        if (filled($this->configuredNames[$key] ?? null)) {
            return $this->configuredNames[$key];
        }

        return $fallbackTransKey ? trans($fallbackTransKey) : '';
    }

    /**
     * Load every custom menu name in a single query, keyed by menu key.
     */
    private function loadConfiguredNames(): array
    {
        $prefix = 'general.settings.menu.';

        return $this->coreConfigRepository
            ->findWhere([['code', 'like', $prefix.'%']], ['code', 'value'])
            ->mapWithKeys(fn ($config) => [Str::after($config->code, $prefix) => $config->value])
            ->all();
    }

    /**
     * Prepare menu items.
     */
    private function prepareMenuItems(): void
    {
        $menuWithDotNotation = [];

        foreach ($this->configMenu as $item) {
            if (strpos(request()->url(), route($item['route'])) !== false) {
                $this->currentKey = $item['key'];
            }

            $menuWithDotNotation[$item['key']] = $item;
        }

        $menu = Arr::undot(Arr::dot($menuWithDotNotation));

        foreach ($menu as $menuItemKey => $menuItem) {
            if (! $this->isMenuItem($menuItem)) {
                foreach ($this->orphanedMenuItems($menuItem) as $orphan) {
                    $this->addItem($orphan);
                }

                continue;
            }

            $this->addItem($this->makeMenuItem($menuItemKey, $menuItem));
        }
    }

    // Arr::undot() invents a container, holding no item keys, for a permitted leaf whose parent was filtered away.
    private function isMenuItem(mixed $node): bool
    {
        return is_array($node) && isset($node['key'], $node['name'], $node['route']);
    }

    private function makeMenuItem(string $key, array $data): MenuItem
    {
        return new MenuItem(
            key: $key,
            name: $this->getLabel($key, $data['name']),
            route: $data['route'],
            url: $data['url'],
            sort: $data['sort'],
            icon: $data['icon-class'],
            info: trans($data['info'] ?? ''),
            children: $this->processSubMenuItems($data),
        );
    }

    // Lift the granted descendants of a filtered-away parent, so a leaf still renders instead of crashing the menu.
    private function orphanedMenuItems(array $nodes): array
    {
        $items = [];

        foreach ($nodes as $node) {
            if (! is_array($node)) {
                continue;
            }

            if ($this->isMenuItem($node)) {
                $items[] = $this->makeMenuItem($node['key'], $node);

                continue;
            }

            $items = array_merge($items, $this->orphanedMenuItems($node));
        }

        return $items;
    }

    // Process sub menu items.
    private function processSubMenuItems($menuItem): Collection
    {
        return collect($menuItem)
            ->sortBy('sort')
            ->filter(fn ($value) => is_array($value))
            ->flatMap(fn ($node) => $this->isMenuItem($node)
                ? [$this->makeMenuItem($node['key'], $node)]
                : $this->orphanedMenuItems($node))
            ->values();
    }

    /**
     * Get current active menu.
     */
    public function getCurrentActiveMenu(?string $area = null): ?MenuItem
    {
        $currentKey = implode('.', array_slice(explode('.', $this->currentKey), 0, 2));

        return $this->findMatchingItem($this->getItems($area), $currentKey);
    }

    /**
     * Finding the matching item.
     */
    private function findMatchingItem($items, $currentKey): ?MenuItem
    {
        foreach ($items as $item) {
            if ($item->key == $currentKey) {
                return $item;
            }

            if ($item->haveChildren()) {
                $matchingChild = $this->findMatchingItem($item->getChildren(), $currentKey);

                if ($matchingChild) {
                    return $matchingChild;
                }
            }
        }

        return null;
    }
}
