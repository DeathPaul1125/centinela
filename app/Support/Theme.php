<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

/**
 * Colores de la interfaz. Se guardan en la tabla settings y llegan a la pagina
 * como variables CSS, de las que salen las clases bg-side, bg-brand y bg-surface.
 */
class Theme
{
    /** Barra lateral azul oscuro, contenido claro. */
    public const DEFAULTS = [
        'sidebar' => '#0b1f4b',
        'primary' => '#2563eb',
        'content' => '#f5f7fb',
    ];

    public const PRESETS = [
        ['name' => 'Azul oscuro', 'sidebar' => '#0b1f4b', 'primary' => '#2563eb', 'content' => '#f5f7fb'],
        ['name' => 'Medianoche', 'sidebar' => '#111827', 'primary' => '#4f46e5', 'content' => '#f6f7f9'],
        ['name' => 'Petróleo', 'sidebar' => '#0f3d3e', 'primary' => '#0d9488', 'content' => '#f4f8f7'],
        ['name' => 'Bosque', 'sidebar' => '#14321f', 'primary' => '#16a34a', 'content' => '#f5f8f5'],
        ['name' => 'Vino', 'sidebar' => '#4a1026', 'primary' => '#be123c', 'content' => '#faf6f7'],
        ['name' => 'Claro', 'sidebar' => '#ffffff', 'primary' => '#2563eb', 'content' => '#f5f7fb'],
    ];

    private static ?array $colors = null;

    /** Colores vigentes (hex). */
    public static function colors(): array
    {
        if (self::$colors !== null) {
            return self::$colors;
        }

        $colors = self::DEFAULTS;
        try {
            $stored = Setting::whereIn('key', ['theme_sidebar', 'theme_primary', 'theme_content'])->pluck('value', 'key');
            foreach ($colors as $name => $default) {
                $value = $stored["theme_{$name}"] ?? null;
                if (is_string($value) && self::isHex($value)) {
                    $colors[$name] = strtolower($value);
                }
            }
        } catch (Throwable) {
            // Antes de instalar no hay tablas: valen los colores de fabrica.
        }

        return self::$colors = $colors;
    }

    public static function save(array $colors): void
    {
        foreach (array_keys(self::DEFAULTS) as $name) {
            if (isset($colors[$name]) && self::isHex($colors[$name])) {
                Setting::updateOrCreate(['key' => "theme_{$name}"], ['value' => strtolower($colors[$name])]);
            }
        }
        self::$colors = null;
    }

    public static function reset(): void
    {
        Setting::whereIn('key', ['theme_sidebar', 'theme_primary', 'theme_content'])->delete();
        self::$colors = null;
    }

    public static function isHex(string $value): bool
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1;
    }

    /** Declaraciones CSS para :root. El color del texto se elige solo, por contraste. */
    public static function css(): string
    {
        $c = self::colors();

        return sprintf(
            '--c-sidebar:%s;--c-sidebar-fg:%s;--c-primary:%s;--c-primary-fg:%s;--c-content:%s;',
            self::channels($c['sidebar']),
            self::foreground($c['sidebar']),
            self::channels($c['primary']),
            self::foreground($c['primary']),
            self::channels($c['content']),
        );
    }

    /** "#0b1f4b" -> "11 31 75" */
    private static function channels(string $hex): string
    {
        return implode(' ', self::rgb($hex));
    }

    private static function rgb(string $hex): array
    {
        return [hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2))];
    }

    /** Blanco sobre fondos oscuros, casi negro sobre fondos claros (luminancia WCAG). */
    private static function foreground(string $hex): string
    {
        [$r, $g, $b] = array_map(function (int $v) {
            $v /= 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, self::rgb($hex));

        return (0.2126 * $r + 0.7152 * $g + 0.0722 * $b) > 0.4 ? '17 24 39' : '255 255 255';
    }
}
