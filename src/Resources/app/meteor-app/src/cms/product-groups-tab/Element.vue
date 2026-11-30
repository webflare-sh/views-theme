<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtIcon, MtLoader } from '@shopware-ag/meteor-component-library';
import {
    getDatasetId,
    getDefaultConfig,
    normalizeConfig,
    type CmsElementPayload,
    type ProductGroupsTabConfig,
    type ProductGroupsTabGroup,
} from './types';
import { t } from '../../i18n';

interface DisplayTab {
    id: string;
    label: string;
    showCategoryButton: boolean;
}

const datasetId = getDatasetId();
const isLoading = ref(true);
const config = ref<ProductGroupsTabConfig>(getDefaultConfig());
const activeIndex = ref(0);
const entityNames = ref<Record<string, string>>({});

const productStreamRepo = data.repository('product_stream');
const categoryRepo = data.repository('category');

let unsubscribe: (() => void) | null = null;

const title = computed(() => config.value.title.value.trim());

const displayTabs = computed<DisplayTab[]>(() => {
    const groups = config.value.groups.value;
    if (groups.length === 0) {
        return [
            { id: 'demo-1', label: t('viewsTheme.sw-cms.elements.productGroupsTab.preview.tabOne'), showCategoryButton: false },
            { id: 'demo-2', label: t('viewsTheme.sw-cms.elements.productGroupsTab.preview.tabTwo'), showCategoryButton: false },
            { id: 'demo-3', label: t('viewsTheme.sw-cms.elements.productGroupsTab.preview.tabThree'), showCategoryButton: false },
        ];
    }

    return groups.map((group, index) => ({
        id: group.id || `tab-${index}`,
        label: resolveTabLabel(group, index),
        showCategoryButton: group.sourceType === 'category' && group.showCategoryButton,
    }));
});

const activeTab = computed<DisplayTab | null>(() => displayTabs.value[activeIndex.value] ?? displayTabs.value[0] ?? null);

function resolveTabLabel(group: ProductGroupsTabGroup, index: number): string {
    const customName = group.name.trim();
    if (customName !== '') {
        return customName;
    }

    if (group.sourceType === 'product_stream' && group.productStreamId) {
        const resolved = entityNames.value[`product_stream:${group.productStreamId}`];
        if (resolved) {
            return resolved;
        }
    }

    if (group.sourceType === 'category' && group.categoryId) {
        const resolved = entityNames.value[`category:${group.categoryId}`];
        if (resolved) {
            return resolved;
        }
    }

    return t('viewsTheme.sw-cms.elements.productGroupsTab.config.groupFallbackTitle', { index: index + 1 });
}

async function loadMissingEntityNames(groups: ProductGroupsTabGroup[]): Promise<void> {
    const missingStreams: string[] = [];
    const missingCategories: string[] = [];

    for (const group of groups) {
        if (group.sourceType === 'product_stream' && group.productStreamId) {
            if (entityNames.value[`product_stream:${group.productStreamId}`] === undefined) {
                missingStreams.push(group.productStreamId);
            }
        } else if (group.sourceType === 'category' && group.categoryId) {
            if (entityNames.value[`category:${group.categoryId}`] === undefined) {
                missingCategories.push(group.categoryId);
            }
        }
    }

    if (missingStreams.length === 0 && missingCategories.length === 0) {
        return;
    }

    if (missingStreams.length > 0) {
        const unique = [...new Set(missingStreams)];
        const criteria = new data.Classes.Criteria(1, unique.length);
        criteria.setIds(unique);
        const streams = await productStreamRepo.search(criteria);
        streams?.forEach((stream) => {
            entityNames.value[`product_stream:${stream.id}`] = stream.translated?.name || stream.name || '';
        });
    }

    if (missingCategories.length > 0) {
        const unique = [...new Set(missingCategories)];
        const criteria = new data.Classes.Criteria(1, unique.length);
        criteria.setIds(unique);
        const categories = await categoryRepo.search(criteria);
        categories?.forEach((category) => {
            entityNames.value[`category:${category.id}`] = category.translated?.name || category.name || '';
        });
    }
}

function applyElement(payload: unknown): Promise<void> {
    if (!payload || typeof payload !== 'object') {
        return Promise.resolve();
    }

    const nextConfig = normalizeConfig((payload as CmsElementPayload).config);
    config.value = nextConfig;
    if (activeIndex.value >= displayTabs.value.length) {
        activeIndex.value = 0;
    }

    return loadMissingEntityNames(nextConfig.groups.value);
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
        class="wf-pgt-element__loading"
        role="status"
        aria-busy="true"
    >
        <MtLoader :backdrop="false" />
    </div>

    <div
        v-else
        class="wf-pgt-element"
    >
        <h2
            v-if="title"
            class="wf-pgt-element__title"
        >
            {{ title }}
        </h2>

        <div class="wf-pgt-element__tabs">
            <button
                v-for="(tab, index) in displayTabs"
                :key="tab.id"
                type="button"
                class="wf-pgt-element__tab"
                :class="{ 'is--active': index === activeIndex }"
                @click="activeIndex = index"
            >
                {{ tab.label }}
            </button>
        </div>

        <div class="wf-pgt-element__carousel">
            <MtIcon
                name="regular-chevron-left"
                size="var(--wf-pgt-element-carousel-icon-size, var(--scale-size-16))"
            />

            <div class="wf-pgt-element__products">
                <div
                    v-for="slot in 3"
                    :key="slot"
                    class="wf-pgt-element__card"
                >
                    <div class="wf-pgt-element__card-image"></div>
                    <div class="wf-pgt-element__card-line"></div>
                    <div class="wf-pgt-element__card-line wf-pgt-element__card-line--short"></div>
                </div>
            </div>

            <MtIcon
                name="regular-chevron-right"
                size="var(--wf-pgt-element-carousel-icon-size, var(--scale-size-16))"
            />
        </div>

        <div
            v-if="activeTab && activeTab.showCategoryButton"
            class="wf-pgt-element__action"
        >
            <span class="wf-pgt-element__button">
                {{ t('viewsTheme.sw-cms.elements.productGroupsTab.preview.goToCategory') }}
            </span>
        </div>
    </div>
</template>

<style scoped>
.wf-pgt-element__loading {
    position: relative;
    min-height: var(--wf-pgt-element-loading-min-height, var(--scale-size-160));
}

.wf-pgt-element {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-element-gap, var(--scale-size-16));
    padding-block: var(--wf-pgt-element-padding-block, var(--scale-size-12));
    padding-inline: var(--wf-pgt-element-padding-inline, var(--scale-size-4));
}

.wf-pgt-element__title {
    margin: var(--wf-pgt-element-title-margin, var(--scale-size-0));
    font-size: var(--wf-pgt-element-title-font-size, var(--font-size-l));
    font-weight: var(--wf-pgt-element-title-font-weight, var(--font-weight-semibold));
    color: var(--wf-pgt-element-title-color, var(--color-text-primary-default));
}

.wf-pgt-element__tabs {
    display: flex;
    flex-wrap: wrap;
    gap: var(--wf-pgt-element-tabs-gap, var(--scale-size-20));
}

.wf-pgt-element__tab {
    padding-block-start: var(--wf-pgt-element-tab-padding-top, var(--scale-size-4));
    padding-inline: var(--wf-pgt-element-tab-padding-inline, var(--scale-size-0));
    padding-block-end: var(--wf-pgt-element-tab-padding-bottom, var(--scale-size-6));
    border-width: var(--wf-pgt-element-tab-border-width, var(--scale-size-0));
    border-style: none;
    border-bottom-width: var(--wf-pgt-element-tab-indicator-width, var(--scale-size-2));
    border-bottom-style: solid;
    border-bottom-color: var(--wf-pgt-element-tab-border-color, transparent);
    background-color: var(--wf-pgt-element-tab-bg, transparent);
    font-size: var(--wf-pgt-element-tab-font-size, var(--font-size-xs));
    font-weight: var(--wf-pgt-element-tab-font-weight, var(--font-weight-regular));
    color: var(--wf-pgt-element-tab-color, var(--color-text-secondary-default));
    cursor: pointer;

    &.is--active {
        --wf-pgt-element-tab-border-color: var(--color-interaction-primary-default);
        --wf-pgt-element-tab-color: var(--color-text-primary-default);
        --wf-pgt-element-tab-font-weight: var(--font-weight-semibold);
    }
}

.wf-pgt-element__carousel {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: var(--wf-pgt-element-carousel-gap, var(--scale-size-12));
    color: var(--wf-pgt-element-carousel-color, var(--color-icon-primary-default));
}

.wf-pgt-element__products {
    display: grid;
    grid-template-columns: repeat(var(--wf-pgt-element-products-columns, 3), minmax(0, 1fr));
    gap: var(--wf-pgt-element-products-gap, var(--scale-size-16));
}

.wf-pgt-element__card {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-element-card-gap, var(--scale-size-10));
    padding: var(--wf-pgt-element-card-padding, var(--scale-size-12));
    border-width: var(--wf-pgt-element-card-border-width, var(--scale-size-1));
    border-style: solid;
    border-color: var(--wf-pgt-element-card-border-color, var(--color-border-primary-default));
    border-radius: var(--wf-pgt-element-card-border-radius, var(--border-radius-s));
    background-color: var(--wf-pgt-element-card-bg, var(--color-background-primary-default));
}

.wf-pgt-element__card-image {
    aspect-ratio: var(--wf-pgt-element-card-image-aspect-ratio, 4 / 3);
    border-radius: var(--wf-pgt-element-card-image-border-radius, var(--border-radius-xs));
    background-color: var(--wf-pgt-element-card-image-bg, var(--color-background-tertiary-default));
}

.wf-pgt-element__card-line {
    width: var(--wf-pgt-element-card-line-width, 100%);
    height: var(--wf-pgt-element-card-line-height, var(--scale-size-10));
    border-radius: var(--wf-pgt-element-card-line-border-radius, var(--border-radius-xs));
    background-color: var(--wf-pgt-element-card-line-bg, var(--color-border-primary-default));

    &.wf-pgt-element__card-line--short {
        --wf-pgt-element-card-line-width: 60%;
    }
}

.wf-pgt-element__action {
    display: flex;
    justify-content: center;
    margin-block-start: var(--wf-pgt-element-action-margin-top, var(--scale-size-4));
}

.wf-pgt-element__button {
    display: inline-flex;
    align-items: center;
    padding-block: var(--wf-pgt-element-button-padding-block, var(--scale-size-6));
    padding-inline: var(--wf-pgt-element-button-padding-inline, var(--scale-size-16));
    border-radius: var(--wf-pgt-element-button-border-radius, var(--border-radius-button));
    background-color: var(--wf-pgt-element-button-bg, var(--color-interaction-primary-default));
    color: var(--wf-pgt-element-button-color, var(--color-text-static-default));
    font-size: var(--wf-pgt-element-button-font-size, var(--font-size-2xs));
    font-weight: var(--wf-pgt-element-button-font-weight, var(--font-weight-semibold));
}
</style>
