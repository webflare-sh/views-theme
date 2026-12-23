import type {} from '../../env';
import { normalizeItemWidth } from '../shared/itemWidth.ts';

export const ELEMENT_NAME = 'views-product-groups-tab';
export const LOCATION_ELEMENT = `${ELEMENT_NAME}-element`;
export const LOCATION_CONFIG = `${ELEMENT_NAME}-config`;
export const LOCATION_PREVIEW = `${ELEMENT_NAME}-preview`;

export type ProductGroupsTabSourceType = 'product_stream' | 'category';

export interface SelectOption<T extends string = string> {
    id: string;
    value: T;
    label: string;
}

export interface ProductGroupsTabGroup {
    id: string;
    sourceType: ProductGroupsTabSourceType;
    productStreamId: string | null;
    categoryId: string | null;
    name: string;
    showCategoryButton: boolean;
}

export interface ProductGroupsTabConfig {
    title: {
        source: 'static';
        value: string;
    };
    groups: {
        source: 'static';
        value: ProductGroupsTabGroup[];
        required?: boolean;
    };
    boxLayout: {
        source: 'static';
        value: string;
    };
    elMinWidth: {
        source: 'static';
        value: number | null;
    };
    productLimit: {
        source: 'static';
        value: number;
    };
}

export interface CmsElementPayload {
    id?: string;
    type?: string;
    config?: Partial<ProductGroupsTabConfig>;
    [key: string]: unknown;
}

export function getDefaultConfig(): ProductGroupsTabConfig {
    return {
        title: { source: 'static', value: '' },
        groups: { source: 'static', value: [], required: true },
        boxLayout: { source: 'static', value: 'standard' },
        elMinWidth: { source: 'static', value: null },
        productLimit: { source: 'static', value: 12 },
    };
}

export function createGroupId(): string {
    if (typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function') {
        return crypto.randomUUID().replace(/-/g, '');
    }

    return `${Date.now().toString(16)}${Math.random().toString(16).slice(2, 10)}`;
}

export function normalizeGroups(raw: unknown): ProductGroupsTabGroup[] {
    if (!Array.isArray(raw)) {
        return [];
    }

    return raw
        .filter((entry): entry is Record<string, unknown> => entry !== null && typeof entry === 'object')
        .map((entry) => {
            const sourceType: ProductGroupsTabSourceType =
                entry.sourceType === 'category' ? 'category' : 'product_stream';

            return {
                id: typeof entry.id === 'string' && entry.id !== '' ? entry.id : createGroupId(),
                sourceType,
                productStreamId: typeof entry.productStreamId === 'string' ? entry.productStreamId : null,
                categoryId: typeof entry.categoryId === 'string' ? entry.categoryId : null,
                name: typeof entry.name === 'string' ? entry.name : '',
                showCategoryButton: sourceType === 'category' ? Boolean(entry.showCategoryButton) : false,
            };
        });
}

export function normalizeConfig(raw: Partial<ProductGroupsTabConfig> | undefined): ProductGroupsTabConfig {
    const defaults = getDefaultConfig();

    return {
        title: {
            source: 'static',
            value: typeof raw?.title?.value === 'string' ? raw.title.value : defaults.title.value,
        },
        groups: {
            source: 'static',
            value: normalizeGroups(raw?.groups?.value),
            required: true,
        },
        boxLayout: {
            source: 'static',
            value: typeof raw?.boxLayout?.value === 'string' ? raw.boxLayout.value : defaults.boxLayout.value,
        },
        elMinWidth: {
            source: 'static',
            value: normalizeItemWidth(raw?.elMinWidth?.value),
        },
        productLimit: {
            source: 'static',
            value:
                typeof raw?.productLimit?.value === 'number' && Number.isFinite(raw.productLimit.value)
                    ? raw.productLimit.value
                    : defaults.productLimit.value,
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
