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
                'navigation' => trans('admin::app.layouts.ui.navigation'),
                'open' => trans('admin::app.layouts.ui.open-navigation'),
                'close' => trans('admin::app.layouts.ui.close-navigation'),
                'collapse' => trans('admin::app.layouts.sidebar.collapse'),
                'expand' => trans('admin::app.layouts.sidebar.expand'),
                'resize' => trans('admin::app.layouts.ui.resize-navigation'),
            ],
        ];
    }

    public static function drawerWidth(): int
    {
        $width = (int) (request()->cookie('sidebar_width') ?? 0);

        return ($width >= 180 && $width <= 350) ? $width : 220;
    }

    public static function themeToggle(): array
    {
        return [
            'dark' => (bool) (request()->cookie('dark_mode') ?? false),
            'labels' => [
                'light' => trans('admin::app.layouts.ui.theme-light'),
                'dark' => trans('admin::app.layouts.ui.theme-dark'),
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
                'menu' => trans('admin::app.layouts.ui.profile-menu'),
                'account' => trans('admin::app.layouts.my-account'),
                'signout' => trans('admin::app.layouts.sign-out'),
            ],
        ];
    }
}
