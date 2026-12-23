import type {} from '../../env';
import { isMediaId } from '../shared/media.ts';

export const ELEMENT_NAME = 'views-slider';
export const LOCATION_ELEMENT = `${ELEMENT_NAME}-element`;
export const LOCATION_CONFIG = `${ELEMENT_NAME}-config`;
export const LOCATION_PREVIEW = `${ELEMENT_NAME}-preview`;

export const VIEWPORTS = ['mobile', 'tablet', 'desktop'] as const;
export const HEADING_TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as const;
export const ALIGNMENTS = ['start', 'center', 'end'] as const;
export const LINK_TYPES = ['none', 'url', 'category', 'product', 'landing_page'] as const;
export const TARGET_FIELDS = { category: 'categoryId', product: 'productId', landing_page: 'landingPageId' } as const;

export type Viewport = typeof VIEWPORTS[number];
export type MaxHeight = { pixels: number | null; auto: boolean };
export type EntityType = keyof typeof TARGET_FIELDS;
type LinkType = typeof LINK_TYPES[number];
type StaticField<T> = { source: 'static'; value: T };
type Ratio = { width: number | null; height: number | null };

export interface SliderItem {
    id: string;
    media: Record<Viewport, string | null>;
    backgroundColor: string;
    alignment: typeof ALIGNMENTS[number];
    title: string;
    headingTag: typeof HEADING_TAGS[number];
    description: string;
    linkType: LinkType;
    url: string;
    categoryId: string | null;
    productId: string | null;
    landingPageId: string | null;
    newTab: boolean;
    linkStyle: 'full' | 'button';
    buttonLabel: string;
}

export interface SliderConfig {
    aspectRatio: StaticField<Record<Viewport, Ratio>>;
    maxHeight: StaticField<Record<Viewport, MaxHeight>>;
    items: StaticField<SliderItem[]>;
    autoplay: StaticField<boolean>;
    autoplayInterval: StaticField<number>;
}

export interface CmsElementPayload {
    config?: Partial<SliderConfig>;
    [key: string]: unknown;
}

function createItemId(): string {
    return Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
}

function text(value: unknown): string {
    return typeof value === 'string' ? value : '';
}

function positive(value: unknown): number | null {
    return typeof value === 'number' && Number.isSafeInteger(value) && value > 0 ? value : null;
}

function maxHeightValue(value: unknown): MaxHeight {
    if (value && typeof value === 'object') {
        return {
            pixels: 'pixels' in value ? positive(value.pixels) : null,
            auto: 'auto' in value && value.auto === true,
        };
    }
    return { pixels: positive(value), auto: value === 'auto' };
}

function ratio(value?: Ratio): Ratio {
    return { width: positive(value?.width), height: positive(value?.height) };
}

export function normalizeInterval(value: unknown): number {
    const ms = positive(value);
    return ms && ms <= 2147483647 ? ms : 5000;
}

function createItem(item: Partial<SliderItem> = {}): SliderItem {
    const linkType = LINK_TYPES.find(type => type === item.linkType) ?? 'none';
    return {
        id: isMediaId(item.id) ? item.id : createItemId(),
        media: {
            mobile: isMediaId(item.media?.mobile) ? item.media.mobile : null,
            tablet: isMediaId(item.media?.tablet) ? item.media.tablet : null,
            desktop: isMediaId(item.media?.desktop) ? item.media.desktop : null,
        },
        backgroundColor: text(item.backgroundColor),
        alignment: ALIGNMENTS.find(value => value === item.alignment) ?? 'start',
        title: text(item.title),
        headingTag: HEADING_TAGS.find(tag => tag === item.headingTag) ?? 'h2',
        description: text(item.description),
        linkType,
        url: linkType === 'url' ? text(item.url) : '',
        categoryId: linkType === 'category' && isMediaId(item.categoryId) ? item.categoryId : null,
        productId: linkType === 'product' && isMediaId(item.productId) ? item.productId : null,
        landingPageId: linkType === 'landing_page' && isMediaId(item.landingPageId) ? item.landingPageId : null,
        newTab: item.newTab === true,
        linkStyle: item.linkStyle === 'button' ? 'button' : 'full',
        buttonLabel: text(item.buttonLabel),
    };
}

function normalizeItems(raw: SliderItem[]): SliderItem[] {
    const seen = new Set<string>();
    const items: SliderItem[] = [];
    for (const entry of raw) {
        if (!entry || typeof entry !== 'object' || Array.isArray(entry)) {
            continue;
        }
        const item = createItem(entry);
        if (seen.has(item.id)) {
            item.id = createItemId();
        }
        seen.add(item.id);
        items.push(item);
    }
    return items;
}

export function normalizeConfig(raw?: Partial<SliderConfig>): SliderConfig {
    const { aspectRatio, maxHeight, autoplay, autoplayInterval, items } = raw ?? {};
    const ratios = aspectRatio?.source === 'static' ? aspectRatio.value : undefined;
    const heights = maxHeight?.source === 'static' ? maxHeight.value : undefined;
    return {
        aspectRatio: {
            source: 'static',
            value: { mobile: ratio(ratios?.mobile), tablet: ratio(ratios?.tablet), desktop: ratio(ratios?.desktop) },
        },
        maxHeight: {
            source: 'static',
            value: {
                mobile: maxHeightValue(heights?.mobile),
                tablet: maxHeightValue(heights?.tablet),
                desktop: maxHeightValue(heights?.desktop),
            },
        },
        items: {
            source: 'static',
            value: items?.source === 'static' && Array.isArray(items.value) ? normalizeItems(items.value) : [createItem()],
        },
        autoplay: { source: 'static', value: autoplay?.source === 'static' && autoplay.value === true },
        autoplayInterval: {
            source: 'static',
            value: normalizeInterval(autoplayInterval?.source === 'static' ? autoplayInterval.value : null),
        },
    };
}

export function getDefaultConfig(): SliderConfig {
    return normalizeConfig();
}

function smallerViewports(viewport: Viewport): Viewport[] {
    return VIEWPORTS.slice(0, VIEWPORTS.indexOf(viewport));
}

export function getInheritedRatio(ratios: Record<Viewport, Ratio>, viewport: Viewport) {
    const source = smallerViewports(viewport).findLast(key => ratios[key].width && ratios[key].height);
    return { source, value: source ? ratios[source] : { width: 16, height: 9 } };
}

export function updateMaxHeight(heights: Record<Viewport, MaxHeight>, viewport: Viewport, change: Partial<MaxHeight>) {
    return { ...heights, [viewport]: { ...heights[viewport], ...change } };
}

export function getInheritedMaxHeight(heights: Record<Viewport, MaxHeight>, viewport: Viewport) {
    const source = smallerViewports(viewport).findLast(key => heights[key].auto || heights[key].pixels !== null);
    const limit = source && heights[source];
    return { source, value: limit?.auto ? 'auto' : limit?.pixels ?? null };
}

export function isRenderableSlide(item: SliderItem): boolean {
    return item.title.trim() !== '';
}

export function getEffectiveMedia(media: SliderItem['media'], viewport: Viewport, images: ReadonlyMap<string, string | null>) {
    const available = (key: Viewport) => media[key] && images.get(media[key]);
    const source = VIEWPORTS.slice(0, VIEWPORTS.indexOf(viewport) + 1).findLast(available) ?? VIEWPORTS.find(available);
    return source ? { source, url: images.get(media[source]!)! } : null;
}

export function addItem(items: SliderItem[]): SliderItem[] {
    return [...items, createItem()];
}

export function removeItem(items: SliderItem[], itemId: string): SliderItem[] {
    return items.filter(item => item.id !== itemId);
}

export function moveItem(items: SliderItem[], index: number, delta: -1 | 1): SliderItem[] {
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
