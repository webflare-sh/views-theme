export function normalizeItemWidth(value: unknown): number | null {
    if (typeof value === 'string' && /^\d+(?:\.\d+)?(?:px)?$/i.test(value.trim())) {
        value = Number.parseInt(value, 10);
    }

    return typeof value === 'number' && Number.isSafeInteger(value) && value > 0 ? value : null;
}
