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
    mediaPosition: StaticField<'left' | 'right'>;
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
        mediaPosition: { source: 'static', value: 'right' },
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
    if (raw?.mediaPosition?.value === 'left') {
        config.mediaPosition.value = 'left';
    }

    return config;
}

export function getDatasetId(): string {
    const elementId = new URLSearchParams(window.location.search).get('elementId');

    return elementId ? `${ELEMENT_NAME}__config-element__${elementId}` : `${ELEMENT_NAME}__config-element`;
}

export function toPlainClone<T>(value: T): T {
    return JSON.parse(JSON.stringify(value)) as T;
}
