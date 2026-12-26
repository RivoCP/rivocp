<?php

namespace App\Support;

use Filament\Facades\Filament;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Http\Request;
use Openplain\FilamentShadcnTheme\Color as ShadcnColor;

final class PanelTheme
{
    public const COOKIE_NAME = 'rivocp_theme';

    public const DEFAULT_THEME = 'shadcn';

    /**
     * @return array<string, array{label: string, description: string, css: string, font: string, colors: array<string, mixed>}>
     */
    public static function themes(): array
    {
        return [
            'shadcn' => [
                'label' => 'TweakCN / Shadcn',
                'description' => 'Crisp High-Contrast Neutral Zinc Design System (Default)',
                'css' => 'resources/css/filament/admin/shadcn.css',
                'font' => 'Inter',
                'colors' => [
                    'primary' => ShadcnColor::Default,
                    'gray' => Color::Zinc,
                ],
            ],
            'brisk' => [
                'label' => 'RivoCP Cloud',
                'description' => 'Dark-Sidebar Cloud Control Panel (Compact & Modern)',
                'css' => 'resources/css/filament/admin/brisk.css',
                'font' => 'Inter',
                'colors' => [
                    'primary' => Color::Emerald,
                    'gray' => Color::Slate,
                ],
            ],
            'nord' => [
                'label' => 'Nord',
                'description' => 'Arctic Polar Night & Snow Storm (Nord)',
                'css' => 'resources/css/filament/admin/nord.css',
                'font' => 'Inter',
                'colors' => [
                    'danger' => Color::hex('#bf616a'),
                    'gray' => [
                        50 => '#eceff4',
                        100 => '#e5e9f0',
                        200 => '#d8dee9',
                        300 => '#a7b1c5',
                        400 => '#8c9ab3',
                        500 => '#71829b',
                        600 => '#4c566a',
                        700 => '#434c5e',
                        800 => '#3b4252',
                        900 => '#2e3440',
                        950 => '#232831',
                    ],
                    'info' => Color::hex('#81a1c1'),
                    'primary' => [
                        50 => '#FAFCFD',
                        100 => '#F3F9FA',
                        200 => '#E3EFF2',
                        300 => '#CFE6EC',
                        400 => '#ACD4DD',
                        500 => '#88C0D0',
                        600 => '#7AADBB',
                        700 => '#66909B',
                        800 => '#52737D',
                        900 => '#445E66',
                        950 => '#293A3D',
                    ],
                    'secondary' => Color::hex('#5e81ac'),
                    'success' => Color::hex('#a3be8c'),
                    'warning' => Color::hex('#ebcb8b'),
                ],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::themes());
    }

    public static function resolve(?Request $request = null): string
    {
        $request ??= request();
        $candidate = $request->session()->get(self::COOKIE_NAME)
            ?? $request->cookie(self::COOKIE_NAME)
            ?? self::DEFAULT_THEME;

        return in_array($candidate, self::keys(), true)
            ? (string) $candidate
            : self::DEFAULT_THEME;
    }

    public static function applyToPanel(Panel $panel, ?string $themeKey = null): void
    {
        $themes = self::themes();
        $key = ($themeKey !== null && isset($themes[$themeKey]))
            ? $themeKey
            : self::DEFAULT_THEME;

        $config = $themes[$key];

        // 100% DSGVO-compliant: use locally self-hosted Inter font (zero external CDN requests)
        $panel
            ->font($config['font'], provider: LocalFontProvider::class)
            ->colors($config['colors']);

        if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot'))) {
            $panel->viteTheme($config['css']);
        }

        FilamentColor::register($config['colors']);
    }

    public static function applyToCurrentPanel(Request $request): void
    {
        $panel = Filament::getCurrentPanel();
        if (! $panel instanceof Panel) {
            return;
        }

        self::applyToPanel($panel, self::resolve($request));
    }
}
