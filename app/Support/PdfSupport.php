<?php

namespace App\Support;

class PdfSupport
{
    /**
     * Self-contained data URI for the bundled Arabic-capable font.
     * Works for both DomPDF rendering and browser print previews (no file:// restriction).
     */
    public static function arabicFontUri(): string
    {
        return self::dataUri(resource_path('fonts/Tahoma.ttf'));
    }

    public static function arabicBoldFontUri(): string
    {
        return self::dataUri(resource_path('fonts/Tahoma-Bold.ttf'));
    }

    private static function dataUri(string $path): string
    {
        static $cache = [];

        if (! isset($cache[$path])) {
            $cache[$path] = 'data:font/ttf;base64,' . base64_encode((string) file_get_contents($path));
        }

        return $cache[$path];
    }
}
