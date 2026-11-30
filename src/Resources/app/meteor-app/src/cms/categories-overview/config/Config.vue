<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtLoader, MtSelect, MtTextField } from '@shopware-ag/meteor-component-library';
import {
    getDatasetId,
    getDefaultConfig,
    normalizeCategoryIds,
    normalizeConfig,
    toPlainClone,
    type CategoriesOverviewConfig,
    type CategoryOption,
    type CmsElementPayload,
} from '../types';
import CategoryItem from './CategoryItem.vue';
import { t } from '../../../i18n';

const datasetId = getDatasetId();
const isLoading = ref(true);
const rawElement = ref<CmsElementPayload>({ config: getDefaultConfig() });
const config = ref<CategoriesOverviewConfig>(getDefaultConfig());

const categoryOptions = ref<CategoryOption[]>([]);
const categoryLabels = ref<Record<string, string>>({});

const categoryRepo = data.repository('category');

let unsubscribe: (() => void) | null = null;

function applyElement(payload: unknown): void {
    if (!payload || typeof payload !== 'object') {
        return;
    }

    const nextElement = toPlainClone(payload as CmsElementPayload);
    rawElement.value = nextElement;
    config.value = normalizeConfig(nextElement.config);
}

function pushUpdate(): void {
    const updated: CmsElementPayload = {
        ...toPlainClone(rawElement.value),
        config: toPlainClone(config.value),
    };
    rawElement.value = updated;
    void data.update({
        id: datasetId,
        data: updated,
    });
}

function onTitleChange(value: string): void {
    config.value = {
        ...config.value,
        title: {
            ...config.value.title,
            value,
        },
    };
    pushUpdate();
}

function updateCategories(categoryIds: string[]): void {
    config.value = {
        ...config.value,
        categories: {
            ...config.value.categories,
            value: normalizeCategoryIds(categoryIds),
        },
    };
    pushUpdate();
}

function onCategoriesChange(value: unknown): void {
    updateCategories(Array.isArray(value) ? (value as string[]) : []);
}

function onMoveCategory(index: number, delta: number): void {
    const target = index + delta;
    const next = [...config.value.categories.value];
    if (target < 0 || target >= next.length) {
        return;
    }

    const [moved] = next.splice(index, 1);
    if (!moved) {
        return;
    }

    next.splice(target, 0, moved);
    updateCategories(next);
}

function onRemoveCategory(index: number): void {
    const next = [...config.value.categories.value];
    next.splice(index, 1);
    updateCategories(next);
}

function resolveCategoryLabel(categoryId: string, index: number): string {
    return (
        categoryLabels.value[categoryId]
        || t('viewsTheme.sw-cms.elements.categoriesOverview.config.categoryFallbackTitle', { index: index + 1 })
    );
}

async function loadCategories(): Promise<void> {
    const criteria = new data.Classes.Criteria(1, 500);
    criteria.addFilter(data.Classes.Criteria.equalsAny('type', ['page', 'link']));
    criteria.addSorting(data.Classes.Criteria.sort('name', 'ASC'));

    const categories = await categoryRepo.search(criteria);
    const nextOptions: CategoryOption[] = [];

    categories?.forEach((category) => {
        const name = category.translated?.name || category.name || category.id;
        const crumb =
            Array.isArray(category.breadcrumb) && category.breadcrumb.length > 1
                ? category.breadcrumb.join(' / ')
                : name;
        categoryLabels.value[category.id] = crumb;
        nextOptions.push({ id: category.id, value: category.id, label: crumb });
    });

    categoryOptions.value = nextOptions;
}

onMounted(async () => {
    location.startAutoResizer();

    const stop = data.subscribe(datasetId, ({ data: next }) => {
        applyElement(next);
    });
    if (typeof stop === 'function') {
        unsubscribe = stop as () => void;
    }

    try {
        const [initial] = await Promise.all([
            data.get({ id: datasetId }),
            loadCategories(),
        ]);
        applyElement(initial);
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
        class="wf-loading wf-co-config__loading"
        role="status"
        aria-busy="true"
    >
        <MtLoader :backdrop="false" />
    </div>

    <div
        v-else
        class="wf-stack wf-co-config"
    >
        <MtTextField
            :model-value="config.title.value"
            :label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.label.title')"
            :placeholder="t('viewsTheme.sw-cms.elements.categoriesOverview.config.placeholder.title')"
            :help-text="t('viewsTheme.sw-cms.elements.categoriesOverview.config.helpText.title')"
            class="wf-field"
            @update:model-value="onTitleChange"
        />

        <MtSelect
            :model-value="config.categories.value"
            :label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.label.categories')"
            :placeholder="t('viewsTheme.sw-cms.elements.categoriesOverview.config.placeholder.categories')"
            :options="categoryOptions"
            enable-multi-selection
            required
            class="wf-field"
            @update:model-value="onCategoriesChange"
        />

        <div
            v-if="config.categories.value.length === 0"
            class="wf-co-config__empty"
        >
            {{ t('viewsTheme.sw-cms.elements.categoriesOverview.config.emptyCategories') }}
        </div>

        <div
            v-else
            class="wf-stack wf-co-config__selected"
        >
            <span class="wf-co-config__selected-title">
                {{ t('viewsTheme.sw-cms.elements.categoriesOverview.config.label.selectedOrder') }}
            </span>

            <div class="wf-stack wf-co-config__list">
                <CategoryItem
                    v-for="(categoryId, index) in config.categories.value"
                    :key="categoryId"
                    :label="resolveCategoryLabel(categoryId, index)"
                    :is-first="index === 0"
                    :is-last="index === config.categories.value.length - 1"
                    @move-up="onMoveCategory(index, -1)"
                    @move-down="onMoveCategory(index, 1)"
                    @remove="onRemoveCategory(index)"
                />
            </div>
        </div>
    </div>
</template>

<style scoped>
.wf-co-config {
    --wf-stack-gap: var(--wf-co-config-gap, var(--scale-size-24));
    padding-block-start: var(--wf-co-config-padding-top, var(--scale-size-4));
    padding-inline: var(--wf-co-config-padding-inline, var(--scale-size-2));
    padding-block-end: var(--wf-co-config-padding-bottom, var(--scale-size-16));
}

.wf-co-config__selected {
    --wf-stack-gap: var(--wf-co-config-selected-gap, var(--scale-size-12));
}

.wf-co-config__selected-title {
    font-size: var(--wf-co-config-selected-title-font-size, var(--font-size-s));
    font-weight: var(--wf-co-config-selected-title-font-weight, var(--font-weight-bold));
    color: var(--wf-co-config-selected-title-color, var(--color-text-primary-default));
}

.wf-co-config__list {
    --wf-stack-gap: var(--wf-co-config-list-gap, var(--scale-size-8));
}

.wf-co-config__empty {
    padding: var(--wf-co-config-empty-padding, var(--scale-size-16));
    border-width: var(--wf-co-config-empty-border-width, var(--scale-size-1));
    border-style: dashed;
    border-color: var(--wf-co-config-empty-border-color, var(--color-border-primary-default));
    border-radius: var(--wf-co-config-empty-border-radius, var(--border-radius-s));
    color: var(--wf-co-config-empty-color, var(--color-text-secondary-default));
    font-size: var(--wf-co-config-empty-font-size, var(--font-size-xs));
    text-align: center;
}
</style>
