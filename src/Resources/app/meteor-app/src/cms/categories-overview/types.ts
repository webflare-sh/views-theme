import type {} from '../../env';

export const ELEMENT_NAME = 'views-categories-overview';
export const LOCATION_ELEMENT = `${ELEMENT_NAME}-element`;
export const LOCATION_CONFIG = `${ELEMENT_NAME}-config`;
export const LOCATION_PREVIEW = `${ELEMENT_NAME}-preview`;

export interface CategoryOption {
    id: string;
    value: string;
    label: string;
}

export interface CategoriesOverviewConfig {
    title: {
        source: 'static';
        value: string;
    };
    categories: {
        source: 'static';
        value: string[];
        required?: boolean;
    };
    elMinWidth: {
        source: 'static';
        value: string;
    };
}

export interface CmsElementPayload {
    id?: string;
    type?: string;
    config?: Partial<CategoriesOverviewConfig>;
    [key: string]: unknown;
}

export function getDefaultConfig(): CategoriesOverviewConfig {
    return {
        title: { source: 'static', value: '' },
        categories: { source: 'static', value: [], required: true },
        elMinWidth: { source: 'static', value: '' },
    };
}

export function normalizeCategoryIds(raw: unknown): string[] {
    if (!Array.isArray(raw)) {
        return [];
    }

    const unique: string[] = [];
    const seen = new Set<string>();

    for (const entry of raw) {
        if (typeof entry === 'string' && entry !== '' && !seen.has(entry)) {
            seen.add(entry);
            unique.push(entry);
        }
    }

    return unique;
}

export function normalizeConfig(raw: Partial<CategoriesOverviewConfig> | undefined): CategoriesOverviewConfig {
    const defaults = getDefaultConfig();

    return {
        title: {
            source: 'static',
            value: typeof raw?.title?.value === 'string' ? raw.title.value : defaults.title.value,
        },
        categories: {
            source: 'static',
            value: normalizeCategoryIds(raw?.categories?.value),
            required: true,
        },
        elMinWidth: {
            source: 'static',
            value: typeof raw?.elMinWidth?.value === 'string' ? raw.elMinWidth.value : defaults.elMinWidth.value,
        },
    };
}

export function getDatasetId(): string {
    const params = new URLSearchParams(window.location.search);
    const elementId = params.get('elementId');

    return elementId ? `${ELEMENT_NAME}__config-element__${elementId}` : `${ELEMENT_NAME}__config-element`;
}

export function toPlainClone<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}
