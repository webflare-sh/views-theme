import { createI18n } from 'vue-i18n';
import { context } from '@shopware-ag/meteor-admin-sdk';
import enGB from '../snippet/en-GB.json';
import deDE from '../snippet/de-DE.json';

type SupportedLocale = 'en' | 'de';

function resolveLocale(locale: string): SupportedLocale {
    return locale.toLowerCase().startsWith('de') ? 'de' : 'en';
}

export const i18n = createI18n({
    legacy: false,
    locale: 'en' as SupportedLocale,
    fallbackLocale: 'en',
    messages: {
        en: enGB,
        de: deDE,
    },
});

export async function initI18n(): Promise<void> {
    try {
        const current = await context.getLocale();
        i18n.global.locale.value = resolveLocale(current.locale);
    } catch {
        i18n.global.locale.value = 'en';
    }

    context.subscribeLocale(({ locale }) => {
        i18n.global.locale.value = resolveLocale(locale);
    });
}

export function t(key: string, params?: Record<string, string | number>): string {
    return params ? i18n.global.t(key, params) : i18n.global.t(key);
}
