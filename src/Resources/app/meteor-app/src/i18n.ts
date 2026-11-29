import { ref } from 'vue';
import { context } from '@shopware-ag/meteor-admin-sdk';
import enGB from '../snippet/en-GB.json';
import deDE from '../snippet/de-DE.json';

type Messages = Record<string, unknown>;

const dictionaries: Record<string, Messages> = {
    'en-GB': enGB,
    'de-DE': deDE,
};

const activeLocale = ref<string>('en-GB');

function resolveLocale(locale: string): string {
    if (locale in dictionaries) {
        return locale;
    }

    if (locale.toLowerCase().startsWith('de')) {
        return 'de-DE';
    }

    return 'en-GB';
}

export async function initI18n(): Promise<void> {
    try {
        const current = await context.getLocale();
        activeLocale.value = resolveLocale(current.locale);
    } catch {
        activeLocale.value = 'en-GB';
    }

    context.subscribeLocale(({ locale }) => {
        activeLocale.value = resolveLocale(locale);
    });
}

function lookup(dict: Messages, key: string): string | undefined {
    let cursor: unknown = dict;

    for (const part of key.split('.')) {
        if (cursor === null || typeof cursor !== 'object' || !(part in cursor)) {
            return undefined;
        }
        cursor = (cursor as Record<string, unknown>)[part];
    }

    return typeof cursor === 'string' ? cursor : undefined;
}

export function t(key: string, params?: Record<string, string | number>): string {
    const template =
        lookup(dictionaries[activeLocale.value] ?? enGB, key) ??
        lookup(enGB, key) ??
        key;

    if (!params) {
        return template;
    }

    return template.replace(/\{(\w+)\}/g, (_, name: string) =>
        params[name] !== undefined ? String(params[name]) : `{${name}}`,
    );
}
