export interface ThemeColors {
    sidebar: string;
    primary: string;
    content: string;
}

export const isHex = (value: string) => /^#[0-9a-fA-F]{6}$/.test(value);

const rgb = (hex: string) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));

/** Blanco sobre fondos oscuros, casi negro sobre claros. Misma regla que app/Support/Theme.php. */
function foreground(hex: string): string {
    const [r, g, b] = rgb(hex).map((v) => {
        const c = v / 255;
        return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.4 ? '17 24 39' : '255 255 255';
}

/** Aplica los colores a la pagina (variables CSS de las que salen bg-side, bg-brand y bg-surface). */
export function applyTheme(colors: ThemeColors) {
    if (!isHex(colors.sidebar) || !isHex(colors.primary) || !isHex(colors.content)) return;
    const style = document.documentElement.style;
    style.setProperty('--c-sidebar', rgb(colors.sidebar).join(' '));
    style.setProperty('--c-sidebar-fg', foreground(colors.sidebar));
    style.setProperty('--c-primary', rgb(colors.primary).join(' '));
    style.setProperty('--c-primary-fg', foreground(colors.primary));
    style.setProperty('--c-content', rgb(colors.content).join(' '));
}
