<?php

declare(strict_types=1);

namespace Walid1508\FilamentTweak\Enums;

enum TweakFeature: string
{
    case Presets = 'presets';
    case Theme = 'theme';
    case Colors = 'colors';
    case Gray = 'gray';
    case Radius = 'radius';
    case Fonts = 'fonts';
    case FontScale = 'fontScale';
    case Sidebar = 'sidebar';
    case Topbar = 'topbar';
    case Layout = 'layout';
    case Density = 'density';
    case ContentWidth = 'contentWidth';
    case Rtl = 'rtl';
    case SidebarToggle = 'sidebarToggle';

    public static function resolve(self | string $feature): ?self
    {
        if ($feature instanceof self) {
            return $feature;
        }

        return self::tryFrom($feature) ?? match (strtolower(trim($feature))) {
            'preset', 'presets' => self::Presets,
            'theme' => self::Theme,
            'color', 'colors', 'accent' => self::Colors,
            'gray', 'graycolors', 'gray-colors', 'gray_colors', 'surface' => self::Gray,
            'radius', 'radii', 'border-radius', 'border_radius' => self::Radius,
            'font', 'fonts', 'font-family', 'font_family' => self::Fonts,
            'fontscale', 'font-scale', 'font_scale', 'font-size', 'font_size' => self::FontScale,
            'sidebar' => self::Sidebar,
            'topbar', 'topbarstyle', 'topbar-style', 'topbar_style' => self::Topbar,
            'layout' => self::Layout,
            'density' => self::Density,
            'width', 'contentwidth', 'content-width', 'content_width' => self::ContentWidth,
            'rtl', 'allowrtl', 'direction', 'dir' => self::Rtl,
            'sidebartoggle', 'sidebar-toggle', 'sidebar_toggle' => self::SidebarToggle,
            default => null,
        };
    }
}
