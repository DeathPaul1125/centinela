export function fmtDate(value: string | null | undefined, empty = '—'): string {
    if (!value) return empty;
    return new Date(value).toLocaleDateString('es', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

export function fmtDateTime(value: string | null | undefined, empty = '—'): string {
    if (!value) return empty;
    return new Date(value).toLocaleString('es', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

/** Días que faltan para una fecha (negativo si ya pasó). */
export function daysUntil(value: string | null | undefined): number | null {
    if (!value) return null;
    return Math.ceil((new Date(value).getTime() - Date.now()) / 86_400_000);
}
