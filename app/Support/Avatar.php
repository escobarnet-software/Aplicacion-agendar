<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Avatares con iniciales generados localmente (sin enviar nombres a servicios externos). */
class Avatar
{
    public static function initials(string $name): string
    {
        return Str::of($name)
            ->replaceMatches('/^(dr|dra|lic|licda|ing)\.?\s+/i', '')
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))
            ->implode('');
    }

    public static function dataUri(string $name, string $color = '#1D4ED8'): string
    {
        $initials = e(static::initials($name));
        $color = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#1D4ED8';
        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64"><rect width="64" height="64" rx="32" fill="{$color}" fill-opacity="0.14"/><text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="Inter,system-ui,sans-serif" font-size="24" font-weight="600" fill="{$color}">{$initials}</text></svg>
        SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
