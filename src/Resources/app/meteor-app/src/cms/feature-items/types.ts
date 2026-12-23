import type {} from '../../env';
import { normalizeItemWidth } from '../shared/itemWidth.ts';
import { isMediaId } from '../shared/media.ts';

export const ELEMENT_NAME = 'views-feature-items';
export const LOCATION_ELEMENT = `${ELEMENT_NAME}-element`;
export const LOCATION_CONFIG = `${ELEMENT_NAME}-config`;
export const LOCATION_PREVIEW = `${ELEMENT_NAME}-preview`;

type StaticField<T> = { source: 'static'; value: T };

export interface FeatureItem {
    id: string;
    title: string;
    description: string;
    mediaId: string | null;
}

export interface FeatureItemsConfig {
    title: StaticField<string>;
    elMinWidth: StaticField<number | null>;
    items: StaticField<FeatureItem[]>;
}

export interface CmsElementPayload {
    config?: Partial<FeatureItemsConfig>;
    [key: string]: unknown;
}

function createItemId(): string {
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
}

function createItem(): FeatureItem {
    return { id: createItemId(), title: '', description: '', mediaId: null };
}

export function getDefaultConfig(): FeatureItemsConfig {
    return {
        title: { source: 'static', value: '' },
        elMinWidth: { source: 'static', value: null },
        items: { source: 'static', value: Array.from({ length: 3 }, createItem) },
    };
}

function normalizeItems(raw: unknown[]): FeatureItem[] {
    const seen = new Set<string>();
    const items: FeatureItem[] = [];
    for (const entry of raw) {
        if (!entry || typeof entry !== 'object' || Array.isArray(entry)) {
            continue;
        }
        const item = entry as Partial<FeatureItem>;
        const id = typeof item.id === 'string' && item.id.trim() && !seen.has(item.id) ? item.id : createItemId();
        seen.add(id);
        items.push({
            id,
            title: typeof item.title === 'string' ? item.title : '',
            description: typeof item.description === 'string' ? item.description : '',
            mediaId: isMediaId(item.mediaId) ? item.mediaId : null,
        });
    }

    return items;
}

function normalizeText(field?: StaticField<string>): StaticField<string> {
    return {
        source: 'static',
        value: field?.source === 'static' && typeof field.value === 'string' ? field.value : '',
    };
}

export function normalizeConfig(raw?: Partial<FeatureItemsConfig>): FeatureItemsConfig {
    const { title, elMinWidth, items } = raw ?? {};
    return {
        title: normalizeText(title),
        elMinWidth: {
            source: 'static',
            value: elMinWidth?.source === 'static' ? normalizeItemWidth(elMinWidth.value) : null,
        },
        items: {
            source: 'static',
            value: items?.source === 'static' && Array.isArray(items.value)
                ? normalizeItems(items.value)
                : getDefaultConfig().items.value,
        },
    };
}

export function addItem(items: FeatureItem[]): FeatureItem[] {
    return [...items, createItem()];
}

export function removeItem(items: FeatureItem[], id: string): FeatureItem[] {
    return items.filter(item => item.id !== id);
}

export function moveItem(items: FeatureItem[], index: number, delta: -1 | 1): FeatureItem[] {
    const target = index + delta;
    if (!items[index] || !items[target]) {
        return items;
    }

    const next = [...items];
    [next[index], next[target]] = [next[target], next[index]];
    return next;
}

export function getDatasetId(): string {
    const elementId = new URLSearchParams(window.location.search).get('elementId');

    return elementId ? `${ELEMENT_NAME}__config-element__${elementId}` : `${ELEMENT_NAME}__config-element`;
}

export function toPlainClone<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}
