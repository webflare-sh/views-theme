import type {} from '../../env';

export const ELEMENT_NAME = 'views-newsletter';
export const LOCATION_ELEMENT = `${ELEMENT_NAME}-element`;
export const LOCATION_CONFIG = `${ELEMENT_NAME}-config`;
export const LOCATION_PREVIEW = `${ELEMENT_NAME}-preview`;

type StaticField<T> = { source: 'static'; value: T };

export interface NewsletterConfig {
    title: StaticField<string>;
    text: StaticField<string>;
    media: StaticField<string | null> & { entity: { name: 'media' } };
    backgroundColor: StaticField<string>;
}

export interface CmsElementPayload {
    config?: Partial<NewsletterConfig>;
    [key: string]: unknown;
}

export function getDefaultConfig(): NewsletterConfig {
    return {
        title: { source: 'static', value: '' },
        text: { source: 'static', value: '' },
        media: { source: 'static', value: null, entity: { name: 'media' } },
        backgroundColor: { source: 'static', value: '' },
    };
}

function isMediaId(value: unknown): value is string {
    return typeof value === 'string' && /^[0-9a-f]{32}$/.test(value);
}

export function isPublicImage(value: unknown): value is { id: string; url: string } {
    if (!value || typeof value !== 'object') {
        return false;
    }

    const media = value as Partial<EntitySchema.Entities['media']>;
    return isMediaId(media.id)
        && !media.private
        && typeof media.url === 'string' && media.url.trim() !== ''
        && typeof media.mimeType === 'string' && /^image\/[a-z0-9.+-]+$/i.test(media.mimeType);
}

export function normalizeConfig(raw?: Partial<NewsletterConfig>): NewsletterConfig {
    const config = getDefaultConfig();
    const text = raw?.text?.value;

    if (typeof raw?.title?.value === 'string') {
        config.title.value = raw.title.value;
    }
    if (typeof text === 'string' && text.replace(/<[^>]*>|&nbsp;|&#160;/gi, '').trim()) {
        config.text.value = text;
    }
    if (raw?.media?.source === 'static' && isMediaId(raw.media.value)) {
        config.media.value = raw.media.value;
    }
    const color = raw?.backgroundColor;
    if (color?.source === 'static' && typeof color.value === 'string' && /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(color.value)) {
        config.backgroundColor.value = color.value;
    }

    return config;
}

export function getPanelBackground(imageUrl: string | null, color: string) {
    const backgroundColor = imageUrl ? '' : color;
    return {
        imageUrl,
        backgroundColor,
        darkText: backgroundColor !== '' && prefersDarkText(backgroundColor),
    };
}

export function prefersDarkText(color: string): boolean {
    const hex = color.length === 4 ? color.slice(1).replace(/./g, '$&$&') : color.slice(1);
    const [red, green, blue] = [0, 2, 4].map((offset) => {
        const value = Number.parseInt(hex.slice(offset, offset + 2), 16) / 255;
        return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * red + 0.7152 * green + 0.0722 * blue;
    return (luminance + 0.05) / 0.05 >= 1.05 / (luminance + 0.05);
}

export function getDatasetId(): string {
    const elementId = new URLSearchParams(window.location.search).get('elementId');

    return elementId ? `${ELEMENT_NAME}__config-element__${elementId}` : `${ELEMENT_NAME}__config-element`;
}

export function toPlainClone<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}
