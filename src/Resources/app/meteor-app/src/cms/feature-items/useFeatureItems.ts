import { computed, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { isPublicImage } from '../shared/media';
import {
    getDatasetId,
    normalizeConfig,
    toPlainClone,
    type CmsElementPayload,
    type FeatureItemsConfig,
} from './types';

export function useFeatureItems() {
    const datasetId = getDatasetId();
    const element = shallowRef<CmsElementPayload>({});
    const config = computed(() => normalizeConfig(element.value.config));
    const isLoading = ref(true);
    const images = ref(new Map<string, string | null>());
    let unsubscribe: unknown;

    function applyElement(payload: unknown): void {
        if (payload && typeof payload === 'object') {
            element.value = toPlainClone(payload as CmsElementPayload);
        }
    }

    function update<K extends keyof FeatureItemsConfig>(key: K, value: FeatureItemsConfig[K]['value']): void {
        if (config.value[key].value === value) {
            return;
        }
        const next = { ...config.value, [key]: { source: 'static', value } };
        element.value = { ...element.value, config: next };
        void data.update({ id: datasetId, data: toPlainClone(element.value) });
    }

    const mediaIds = computed(() => {
        const ids = config.value.items.value.flatMap(item => item.mediaId ? [item.mediaId] : []);
        return [...new Set(ids)].sort().join(',');
    });

    watch(mediaIds, async (ids, _, onCleanup) => {
        const missing = ids.split(',').filter(id => id && !images.value.has(id));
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

        for (const id of missing) {
            images.value.set(id, null);
        }
        media?.forEach(image => {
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

    return { config, isLoading, images, update };
}
