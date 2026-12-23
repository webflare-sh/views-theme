<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtLoader, MtNumberField, MtSelect, MtTextField } from '@shopware-ag/meteor-component-library';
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
import { t } from '../../../i18n';

const datasetId = getDatasetId();
const isLoading = ref(true);
const rawElement = ref<CmsElementPayload>({ config: getDefaultConfig() });
const config = ref<CategoriesOverviewConfig>(getDefaultConfig());

const categoryOptions = ref<CategoryOption[]>([]);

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

function onElMinWidthChange(value: number | null): void {
    config.value = {
        ...config.value,
        elMinWidth: {
            ...config.value.elMinWidth,
            value,
        },
    };
    pushUpdate();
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

        <MtNumberField
            :model-value="config.elMinWidth.value"
            :label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.label.elMinWidth')"
            :placeholder="t('viewsTheme.sw-cms.elements.categoriesOverview.config.placeholder.elMinWidth')"
            :help-text="t('viewsTheme.sw-cms.elements.categoriesOverview.config.helpText.elMinWidth')"
            number-type="int"
            :min="1"
            allow-empty
            class="wf-field"
            @update:model-value="onElMinWidthChange"
        >
            <template #suffix>px</template>
        </MtNumberField>
    </div>
</template>

<style scoped>
.wf-co-config {
    --wf-stack-gap: var(--wf-co-config-gap, var(--scale-size-24));
    padding-block-start: var(--wf-co-config-padding-top, var(--scale-size-4));
    padding-inline: var(--wf-co-config-padding-inline, var(--scale-size-2));
    padding-block-end: var(--wf-co-config-padding-bottom, var(--scale-size-16));
}
</style>
