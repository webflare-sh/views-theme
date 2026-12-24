import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { isPublicImage } from '../shared/media.ts';
import { getDatasetId, normalizeConfig, toPlainClone, type CmsElementPayload, type SliderConfig } from './types.ts';

export function useSlider() {
    const datasetId = getDatasetId();
    const element = shallowRef<CmsElementPayload>({});
    const config = shallowRef(normalizeConfig());
    const isLoading = ref(true);
    const images = ref(new Map<string, string | null>());
    const loadingMedia = ref(false);
    const mediaError = ref(false);
    const retry = ref(0);
    let unsubscribe: unknown;

    function applyElement(payload: unknown): void {
        if (payload && typeof payload === 'object') {
            element.value = toPlainClone(payload as CmsElementPayload);
            config.value = normalizeConfig(element.value.config);
        }
    }

    function update<K extends keyof SliderConfig>(key: K, value: SliderConfig[K]['value']): void {
        config.value = normalizeConfig({ ...config.value, [key]: { source: 'static', value } });
        element.value = { ...element.value, config: config.value };
        void data.update({ id: datasetId, data: toPlainClone(element.value) });
    }

    const mediaIds = computed(() => {
        const ids = config.value.items.value.flatMap(item => Object.values(item.media)).filter(Boolean);
        return [...new Set(ids)].sort().join(',');
    });

    watch([mediaIds, retry], async ([ids], _, onCleanup) => {
        mediaError.value = false;
        const missing = ids.split(',').filter(id => id && !images.value.has(id));
        loadingMedia.value = missing.length > 0;
        if (!missing.length) {
            return;
        }

        let cancelled = false;
        onCleanup(() => { cancelled = true; });
        const criteria = new data.Classes.Criteria(1, missing.length);
        criteria.setIds(missing);
        const media = await data.repository('media').search(criteria).catch(() => null);
        if (cancelled) {
            return;
        }
        loadingMedia.value = false;
        if (!media) {
            mediaError.value = true;
            return;
        }

        for (const id of missing) {
            images.value.set(id, null);
        }
        media.forEach(image => {
            if (isPublicImage(image)) {
                images.value.set(image.id, image.url);
            }
        });
    });

    onMounted(async () => {
        location.startAutoResizer();
        const initial = element.value;
        unsubscribe = data.subscribe(datasetId, ({ data: next }) => applyElement(next));
        try {
            const payload = await data.get({ id: datasetId });
            if (element.value === initial) {
                applyElement(payload);
            }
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

    return { config, isLoading, images, loadingMedia, mediaError, retryMedia: () => retry.value++, update };
}
