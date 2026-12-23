import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import {
    getDatasetId,
    normalizeConfig,
    toPlainClone,
    type CmsElementPayload,
    type NewsletterConfig,
} from './types';
import { isPublicImage } from '../shared/media';

export function useNewsletter() {
    const datasetId = getDatasetId();
    const element = shallowRef<CmsElementPayload>({});
    const config = computed(() => normalizeConfig(element.value.config));
    const isLoading = ref(true);
    const imageUrl = ref<string | null>(null);
    const imageUnavailable = ref(false);
    let unsubscribe: unknown;

    function applyElement(payload: unknown): void {
        if (payload && typeof payload === 'object') {
            element.value = toPlainClone(payload as CmsElementPayload);
        }
    }

    function update<K extends keyof NewsletterConfig>(key: K, value: NewsletterConfig[K]['value']): void {
        const next = normalizeConfig({
            ...config.value,
            [key]: { ...config.value[key], value },
        });
        if (next[key].value === config.value[key].value) {
            return;
        }
        element.value = { ...element.value, config: next };
        void data.update({ id: datasetId, data: toPlainClone(element.value) });
    }

    watch(() => config.value.media.value, async (id, _, onCleanup) => {
        imageUrl.value = null;
        imageUnavailable.value = false;
        if (!id) {
            return;
        }

        let cancelled = false;
        onCleanup(() => { cancelled = true; });
        const media = await data.repository('media').get(id).catch(() => null);
        if (!cancelled) {
            imageUrl.value = isPublicImage(media) ? media.url : null;
            imageUnavailable.value = !imageUrl.value;
        }
    });

    onMounted(async () => {
        location.startAutoResizer();
        unsubscribe = data.subscribe(datasetId, ({ data: next }) => applyElement(next));
        try {
            applyElement(await data.get({ id: datasetId }));
        } finally {
            isLoading.value = false;
        }
    });

    onBeforeUnmount(() => {
        if (typeof unsubscribe === 'function') {
            unsubscribe();
        }
        location.stopAutoResizer();
    });

    return { config, isLoading, imageUrl, imageUnavailable, update };
}
