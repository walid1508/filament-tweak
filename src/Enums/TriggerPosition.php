<?php

declare(strict_types=1);

namespace Walid1508\FilamentTweak\Enums;

use Filament\View\PanelsRenderHook;

enum TriggerPosition: string
{
    case Topbar = 'topbar';
    case TopbarAfter = 'topbar-after';
    case Sidebar = 'sidebar';
    case Floating = 'floating';
    case BottomRight = 'bottom-right';
    case BottomLeft = 'bottom-left';
    case TopRight = 'top-right';
    case TopLeft = 'top-left';

    public function getRenderHook(): string
    {
        return match ($this) {
            self::Topbar => PanelsRenderHook::USER_MENU_BEFORE,
            self::TopbarAfter => PanelsRenderHook::USER_MENU_AFTER,
            self::Sidebar => PanelsRenderHook::SIDEBAR_FOOTER,
            self::Floating,
            self::BottomRight,
            self::BottomLeft,
            self::TopRight,
            self::TopLeft => PanelsRenderHook::BODY_END,
        };
    }

    public function isFloating(): bool
    {
        return match ($this) {
            self::Floating,
            self::BottomRight,
            self::BottomLeft,
            self::TopRight,
            self::TopLeft => true,
            default => false,
        };
    }

    public function getCssClass(): string
    {
        return match ($this) {
            self::Floating, self::BottomRight => 'ft-trigger-floating ft-trigger-bottom-right',
            self::BottomLeft => 'ft-trigger-floating ft-trigger-bottom-left',
            self::TopRight => 'ft-trigger-floating ft-trigger-top-right',
            self::TopLeft => 'ft-trigger-floating ft-trigger-top-left',
            default => 'ft-trigger-topbar',
        };
    }
}
