import type {} from '../../env';

export function imageFileName(url: string): string {
    const name = url.split(/[?#]/, 1)[0].split('/').at(-1) ?? '';
    try {
        return decodeURIComponent(name);
    } catch {
        return name;
    }
}

export function isMediaId(value: unknown): value is string {
    return typeof value === 'string' && /^[0-9a-f]{32}$/.test(value);
}

export function isPublicImage(value: unknown): value is { id: string; url: string } {
    if (!value || typeof value !== 'object') {
        return false;
    }

    const media = value as Partial<EntitySchema.Entities['media']>;
    return isMediaId(media.id)
        && !media.private
        && media.mediaType?.name !== 'SPATIAL_OBJECT'
        && typeof media.url === 'string' && media.url.trim() !== ''
        && typeof media.mimeType === 'string' && /^image\/[a-z0-9.+-]+$/i.test(media.mimeType);
}
