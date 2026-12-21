<?php

namespace Sijilna\Ui\Support;

class NavigationConfig
{
    private const ICONS = [
        'icon-dashboard' => 'dashboard',
        'icon-leads' => 'leads',
        'icon-quote' => 'quote',
        'icon-mail' => 'mail',
        'icon-activity' => 'activity',
        'icon-contact' => 'contact',
        'icon-product' => 'product',
        'icon-setting' => 'settings',
    ];

    public static function drawer(): array
    {
        $items = [];

        foreach (menu()->getItems('admin') as $menuItem) {
            $children = [];

            if ($menuItem->haveChildren()) {
                foreach ($menuItem->getChildren() as $child) {
                    $children[] = [
                        'key' => $child->getKey(),
                        'label' => $child->getName(),
                        'url' => $child->getUrl(),
                        'active' => (bool) $child->isActive(),
                    ];
                }
            }

            $items[] = [
                'key' => $menuItem->getKey(),
                'label' => $menuItem->getName(),
                'url' => $menuItem->getUrl(),
                'icon' => self::ICONS[$menuItem->getIcon()] ?? 'dot',
                'active' => (bool) $menuItem->isActive(),
                'children' => $children,
            ];
        }

        return [
            'items' => $items,
            'collapsed' => (bool) (request()->cookie('sidebar_collapsed') ?? 0),
            'width' => self::drawerWidth(),
            'labels' => [
                'navigation' => trans('admin::app.components.layouts.ui.navigation'),
                'open' => trans('admin::app.components.layouts.ui.open-navigation'),
                'close' => trans('admin::app.components.layouts.ui.close-navigation'),
                'collapse' => trans('admin::app.layouts.sidebar.collapse'),
                'expand' => trans('admin::app.layouts.sidebar.expand'),
                'resize' => trans('admin::app.components.layouts.ui.resize-navigation'),
            ],
        ];
    }

    public static function drawerWidth(): int
    {
        $width = (int) (request()->cookie('sidebar_width') ?? 0);

        return ($width >= 180 && $width <= 350) ? $width : 220;
    }

    public static function commandMenu(string $instance = 'desktop'): array
    {
        return [
            'instance' => $instance,
            'labels' => [
                'title' => trans('admin::app.components.layouts.header.mega-search.title'),
                'shortcut' => 'Ctrl + K',
                'shortcutHint' => trans('admin::app.components.layouts.header.mega-search.shortcut-hint'),
                'emptyResults' => trans('admin::app.components.layouts.header.mega-search.empty-results'),
                'close' => trans('admin::app.common.close'),
                'tabs' => [
                    'leads' => trans('admin::app.components.layouts.header.mega-search.tabs.leads'),
                    'quotes' => trans('admin::app.components.layouts.header.mega-search.tabs.quotes'),
                    'persons' => trans('admin::app.components.layouts.header.mega-search.tabs.persons'),
                    'products' => trans('admin::app.components.layouts.header.mega-search.tabs.products'),
                    'settings' => trans('admin::app.components.layouts.header.mega-search.tabs.settings'),
                    'configurations' => trans('admin::app.components.layouts.header.mega-search.tabs.configurations'),
                ],
                'exploreAll' => [
                    'leads' => trans('admin::app.components.layouts.header.mega-search.explore-all-leads'),
                    'quotes' => trans('admin::app.components.layouts.header.mega-search.explore-all-quotes'),
                    'persons' => trans('admin::app.components.layouts.header.mega-search.explore-all-contacts'),
                    'products' => trans('admin::app.components.layouts.header.mega-search.explore-all-products'),
                    'settings' => trans('admin::app.components.layouts.header.mega-search.explore-all-settings'),
                    'configurations' => trans('admin::app.components.layouts.header.mega-search.explore-all-configurations'),
                ],
                'exploreAllMatching' => [
                    'leads' => trans('admin::app.components.layouts.header.mega-search.explore-all-matching-leads'),
                    'quotes' => trans('admin::app.components.layouts.header.mega-search.explore-all-matching-quotes'),
                    'persons' => trans('admin::app.components.layouts.header.mega-search.explore-all-matching-contacts'),
                    'products' => trans('admin::app.components.layouts.header.mega-search.explore-all-matching-products'),
                ],
            ],
            'routes' => [
                'leads' => route('admin.leads.view', ':id'),
                'quotes' => route('admin.quotes.edit', ':id'),
                'persons' => route('admin.contacts.persons.view', ':id'),
                'products' => route('admin.products.view', ':id'),
            ],
            'tabs' => [
                'leads' => [
                    'endpoint' => route('admin.leads.search'),
                    'queryParams' => [
                        ['search' => 'title', 'searchFields' => 'title:like'],
                        ['search' => 'user.name', 'searchFields' => 'user.name:like'],
                        ['search' => 'person.name', 'searchFields' => 'person.name:like'],
                    ],
                    'explore' => route('admin.leads.index').'?view_type=table&search=',
                    'exploreAll' => route('admin.leads.index'),
                ],
                'quotes' => [
                    'endpoint' => route('admin.quotes.search'),
                    'queryParams' => [
                        ['search' => 'subject', 'searchFields' => 'subject:like'],
                        ['search' => 'description', 'searchFields' => 'description:like'],
                        ['search' => 'user.name', 'searchFields' => 'user.name:like'],
                        ['search' => 'person.name', 'searchFields' => 'person.name:like'],
                    ],
                    'explore' => route('admin.quotes.index').'?search=',
                    'exploreAll' => route('admin.quotes.index'),
                ],
                'products' => [
                    'endpoint' => route('admin.products.search'),
                    'queryParams' => [
                        ['search' => 'name', 'searchFields' => 'name:like'],
                        ['search' => 'sku', 'searchFields' => 'sku:like'],
                        ['search' => 'description', 'searchFields' => 'description:like'],
                    ],
                    'explore' => route('admin.products.index').'?search=',
                    'exploreAll' => route('admin.products.index'),
                ],
                'persons' => [
                    'endpoint' => route('admin.contacts.persons.search'),
                    'queryParams' => [
                        ['search' => 'name', 'searchFields' => 'name:like'],
                        ['search' => 'job_title', 'searchFields' => 'job_title:like'],
                        ['search' => 'user.name', 'searchFields' => 'user.name:like'],
                        ['search' => 'organization.name', 'searchFields' => 'organization.name:like'],
                    ],
                    'explore' => route('admin.contacts.persons.index').'?search=',
                    'exploreAll' => route('admin.contacts.persons.index'),
                ],
                'settings' => [
                    'endpoint' => route('admin.settings.search'),
                    'queryParams' => [],
                    'exploreAll' => route('admin.settings.index'),
                ],
                'configurations' => [
                    'endpoint' => route('admin.configuration.search'),
                    'queryParams' => [],
                    'exploreAll' => route('admin.configuration.index'),
                ],
            ],
        ];
    }

    public static function themeToggle(): array
    {
        return [
            'dark' => (bool) (request()->cookie('dark_mode') ?? false),
            'labels' => [
                'light' => trans('admin::app.components.layouts.ui.theme-light'),
                'dark' => trans('admin::app.components.layouts.ui.theme-dark'),
            ],
        ];
    }

    public static function profileMenu(): array
    {
        $user = auth()->guard('user')->user();

        return [
            'user' => [
                'name' => $user->name,
                'email' => $user->email,
                'image' => $user->image ? $user->image_url : null,
                'initial' => mb_substr($user->name, 0, 1),
            ],
            'accountUrl' => route('admin.user.account.edit'),
            'logoutUrl' => route('admin.session.destroy'),
            'csrf' => csrf_token(),
            'labels' => [
                'menu' => trans('admin::app.components.layouts.ui.profile-menu'),
                'account' => trans('admin::app.layouts.my-account'),
                'signout' => trans('admin::app.layouts.sign-out'),
            ],
        ];
    }
}
