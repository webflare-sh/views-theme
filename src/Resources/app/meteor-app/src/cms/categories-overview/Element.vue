<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtIcon, MtLoader } from '@shopware-ag/meteor-component-library';
import {
    getDatasetId,
    getDefaultConfig,
    normalizeConfig,
    type CategoriesOverviewConfig,
    type CmsElementPayload,
} from './types';
import { t } from '../../i18n';

interface DisplayCategory {
    id: string;
    name: string;
    imageUrl: string | null;
}

const datasetId = getDatasetId();
const isLoading = ref(true);
const config = ref<CategoriesOverviewConfig>(getDefaultConfig());
const resolvedCategories = ref<Record<string, { name: string; imageUrl: string | null }>>({});

const categoryRepo = data.repository('category');

let unsubscribe: (() => void) | null = null;

const heading = computed(() => {
    const customTitle = config.value.title.value.trim();

    return customTitle !== ''
        ? customTitle
        : t('viewsTheme.sw-cms.elements.categoriesOverview.preview.defaultTitle');
});

const displayCategories = computed<DisplayCategory[]>(() => {
    const ids = config.value.categories.value;
    if (ids.length === 0) {
        return [
            { id: 'demo-1', name: t('viewsTheme.sw-cms.elements.categoriesOverview.preview.categoryOne'), imageUrl: null },
            { id: 'demo-2', name: t('viewsTheme.sw-cms.elements.categoriesOverview.preview.categoryTwo'), imageUrl: null },
            { id: 'demo-3', name: t('viewsTheme.sw-cms.elements.categoriesOverview.preview.categoryThree'), imageUrl: null },
            { id: 'demo-4', name: t('viewsTheme.sw-cms.elements.categoriesOverview.preview.categoryFour'), imageUrl: null },
        ];
    }

    return ids.map((id, index) => {
        const entry = resolvedCategories.value[id];

        return {
            id,
            name:
                entry?.name
                || t('viewsTheme.sw-cms.elements.categoriesOverview.config.categoryFallbackTitle', { index: index + 1 }),
            imageUrl: entry?.imageUrl ?? null,
        };
    });
});

async function loadMissingCategories(categoryIds: string[]): Promise<void> {
    const missing = categoryIds.filter((id) => resolvedCategories.value[id] === undefined);
    if (missing.length === 0) {
        return;
    }

    const criteria = new data.Classes.Criteria(1, missing.length);
    criteria.setIds(missing);
    criteria.addAssociation('media');

    const categories = await categoryRepo.search(criteria);
    categories?.forEach((category) => {
        const imageUrl = category.media?.url || category.media?.thumbnails?.[0]?.url || null;
        resolvedCategories.value[category.id] = {
            name: category.translated?.name || category.name || '',
            imageUrl,
        };
    });
}

function applyElement(payload: unknown): Promise<void> {
    if (!payload || typeof payload !== 'object') {
        return Promise.resolve();
    }

    const nextConfig = normalizeConfig((payload as CmsElementPayload).config);
    config.value = nextConfig;

    return loadMissingCategories(nextConfig.categories.value);
}

onMounted(async () => {
    location.startAutoResizer();

    const stop = data.subscribe(datasetId, ({ data: next }) => {
        void applyElement(next);
    });
    if (typeof stop === 'function') {
        unsubscribe = stop as () => void;
    }

    try {
        const initial = await data.get({ id: datasetId });
        await applyElement(initial);
    } finally {
        isLoading.value = false;
    }
});

onBeforeUnmount(() => {
    unsubscribe?.();
    location.stopAutoResizer();
});
</script>

<template>
    <div
        v-if="isLoading"
        class="wf-loading wf-co-element__loading"
        role="status"
        aria-busy="true"
    >
        <MtLoader :backdrop="false" />
    </div>

    <div
        v-else
        class="wf-stack wf-co-element"
    >
        <h2 class="wf-co-element__title">
            {{ heading }}
        </h2>

        <div class="wf-co-element__grid">
            <div
                v-for="item in displayCategories"
                :key="item.id"
                class="wf-stack wf-surface wf-co-element__card"
            >
                <div class="wf-wireframe-media wf-co-element__media">
                    <img
                        v-if="item.imageUrl"
                        :src="item.imageUrl"
                        :alt="item.name"
                        class="wf-co-element__image"
                    />
                    <MtIcon
                        v-else
                        name="regular-image"
                        size="var(--wf-co-element-placeholder-icon-size, var(--scale-size-24))"
                        class="wf-co-element__placeholder-icon"
                    />
                </div>

                <span class="wf-co-element__name">
                    {{ item.name }}
                </span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.wf-co-element {
    --wf-stack-gap: var(--wf-co-element-gap, var(--scale-size-16));
    width: 100%;
    padding-block: var(--wf-co-element-padding-block, var(--scale-size-12));
    padding-inline: var(--wf-co-element-padding-inline, var(--scale-size-4));
}

.wf-co-element__title {
    margin: var(--wf-co-element-title-margin, var(--scale-size-0));
    font-size: var(--wf-co-element-title-font-size, var(--font-size-l));
    font-weight: var(--wf-co-element-title-font-weight, var(--font-weight-semibold));
    color: var(--wf-co-element-title-color, var(--color-text-primary-default));
}

.wf-co-element__grid {
    display: grid;
    grid-template-columns: repeat(var(--wf-co-element-columns, 4), minmax(0, 1fr));
    gap: var(--wf-co-element-grid-gap, var(--scale-size-16));
}

.wf-co-element__card {
    --wf-stack-gap: var(--wf-co-element-card-gap, var(--scale-size-10));
    padding: var(--wf-co-element-card-padding, var(--scale-size-10));
}

.wf-co-element__media {
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: var(--wf-co-element-media-aspect-ratio, 4 / 3);
    overflow: hidden;
}

.wf-co-element__image {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.wf-co-element__placeholder-icon {
    color: var(--wf-co-element-placeholder-icon-color, var(--color-icon-primary-default));
}

.wf-co-element__name {
    font-size: var(--wf-co-element-name-font-size, var(--font-size-xs));
    font-weight: var(--wf-co-element-name-font-weight, var(--font-weight-semibold));
    color: var(--wf-co-element-name-color, var(--color-text-primary-default));
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>
