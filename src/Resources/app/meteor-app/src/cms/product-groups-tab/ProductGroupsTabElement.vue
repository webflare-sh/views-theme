<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtIcon } from '@shopware-ag/meteor-component-library';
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

function applyElement(payload: unknown): void {
    if (!payload || typeof payload !== 'object') {
        return;
    }

    const nextConfig = normalizeConfig((payload as CmsElementPayload).config);
    config.value = nextConfig;
    if (activeIndex.value >= displayTabs.value.length) {
        activeIndex.value = 0;
    }
    void loadMissingEntityNames(nextConfig.groups.value);
}

onMounted(async () => {
    location.startAutoResizer();

    const initial = await data.get({ id: datasetId });
    applyElement(initial);

    const stop = data.subscribe(datasetId, ({ data: next }) => {
        applyElement(next);
    });
    if (typeof stop === 'function') {
        unsubscribe = stop as () => void;
    }
});

onBeforeUnmount(() => {
    unsubscribe?.();
    location.stopAutoResizer();
});
</script>

<template>
    <div class="vi-pgt-element">
        <h2
            v-if="title"
            class="vi-pgt-element__title"
        >
            {{ title }}
        </h2>

        <div class="vi-pgt-element__tabs">
            <button
                v-for="(tab, index) in displayTabs"
                :key="tab.id"
                type="button"
                class="vi-pgt-element__tab"
                :class="{ 'is--active': index === activeIndex }"
                @click="activeIndex = index"
            >
                {{ tab.label }}
            </button>
        </div>

        <div class="vi-pgt-element__carousel">
            <MtIcon
                name="regular-chevron-left"
                size="16px"
            />

            <div class="vi-pgt-element__products">
                <div
                    v-for="slot in 3"
                    :key="slot"
                    class="vi-pgt-element__card"
                >
                    <div class="vi-pgt-element__card-image"></div>
                    <div class="vi-pgt-element__card-line"></div>
                    <div class="vi-pgt-element__card-line vi-pgt-element__card-line--short"></div>
                </div>
            </div>

            <MtIcon
                name="regular-chevron-right"
                size="16px"
            />
        </div>

        <div
            v-if="activeTab && activeTab.showCategoryButton"
            class="vi-pgt-element__action"
        >
            <span class="vi-pgt-element__button">
                {{ t('viewsTheme.sw-cms.elements.productGroupsTab.preview.goToCategory') }}
            </span>
        </div>
    </div>
</template>

<style scoped>
.vi-pgt-element {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 12px 4px;
}

.vi-pgt-element__title {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
    color: var(--color-text-primary-default);
}

.vi-pgt-element__tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 20px;
}

.vi-pgt-element__tab {
    padding: 4px 0 6px;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    font-size: 14px;
    color: var(--color-text-secondary-default);
    cursor: pointer;
}

.vi-pgt-element__tab.is--active {
    border-bottom-color: var(--color-interaction-primary-default);
    color: var(--color-text-primary-default);
    font-weight: 600;
}

.vi-pgt-element__carousel {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr) auto;
    align-items: center;
    gap: 12px;
    color: var(--color-icon-primary-default);
}

.vi-pgt-element__products {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.vi-pgt-element__card {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 12px;
    border: 1px solid var(--color-border-primary-default);
    border-radius: 6px;
    background-color: var(--color-background-primary-default);
}

.vi-pgt-element__card-image {
    aspect-ratio: 4 / 3;
    border-radius: 4px;
    background-color: var(--color-background-tertiary-default);
}

.vi-pgt-element__card-line {
    height: 10px;
    border-radius: 4px;
    background-color: var(--color-border-primary-default);
}

.vi-pgt-element__card-line--short {
    width: 60%;
}

.vi-pgt-element__action {
    display: flex;
    justify-content: center;
    margin-top: 4px;
}

.vi-pgt-element__button {
    display: inline-flex;
    align-items: center;
    padding: 6px 16px;
    border-radius: 4px;
    background-color: var(--color-interaction-primary-default);
    color: var(--color-text-static-default);
    font-size: 12px;
    font-weight: 600;
}
</style>
