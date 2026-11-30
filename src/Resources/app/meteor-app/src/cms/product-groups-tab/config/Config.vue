<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, type Component } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import { MtLoader, MtTabs } from '@shopware-ag/meteor-component-library';
import {
    getDatasetId,
    getDefaultConfig,
    normalizeConfig,
    toPlainClone,
    type CmsElementPayload,
    type ProductGroupsTabConfig,
    type SelectOption,
} from '../types';
import ConfigTab from './ConfigTab.vue';
import SettingsTab from './SettingsTab.vue';
import { t } from '../../../i18n';

interface ConfigTabDefinition {
    labelKey: string;
    component: Component;
    getProps: () => Record<string, unknown>;
}

const datasetId = getDatasetId();
const isLoading = ref(true);
const rawElement = ref<CmsElementPayload>({ config: getDefaultConfig() });
const config = ref<ProductGroupsTabConfig>(getDefaultConfig());

const productStreamOptions = ref<SelectOption[]>([]);
const categoryOptions = ref<SelectOption[]>([]);
const entityNames = ref<Record<string, string>>({});

const productStreamRepo = data.repository('product_stream');
const categoryRepo = data.repository('category');

let unsubscribe: (() => void) | null = null;

const CONFIG_TABS = {
    config: {
        labelKey: 'viewsTheme.sw-cms.elements.productGroupsTab.config.tabs.content',
        component: ConfigTab,
        getProps: () => ({
            config: config.value,
            productStreamOptions: productStreamOptions.value,
            categoryOptions: categoryOptions.value,
            entityNames: entityNames.value,
        }),
    },
    settings: {
        labelKey: 'viewsTheme.sw-cms.elements.productGroupsTab.config.tabs.settings',
        component: SettingsTab,
        getProps: () => ({
            config: config.value,
        }),
    },
} as const satisfies Record<string, ConfigTabDefinition>;

type ConfigTabName = keyof typeof CONFIG_TABS;

const DEFAULT_TAB: ConfigTabName = 'config';
const activeTab = ref<ConfigTabName>(DEFAULT_TAB);

const tabItems = computed(() =>
    (Object.entries(CONFIG_TABS) as [ConfigTabName, ConfigTabDefinition][]).map(([name, tab]) => ({
        name,
        label: t(tab.labelKey),
    })),
);

const activeTabDefinition = computed(() => CONFIG_TABS[activeTab.value]);

function isConfigTab(name: string): name is ConfigTabName {
    return name in CONFIG_TABS;
}

function onTabChange(name: string): void {
    if (isConfigTab(name)) {
        activeTab.value = name;
    }
}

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

function onConfigUpdate(nextConfig: ProductGroupsTabConfig): void {
    config.value = nextConfig;
    pushUpdate();
}

async function loadOptions(): Promise<void> {
    const streamCriteria = new data.Classes.Criteria(1, 500);
    streamCriteria.addFilter(data.Classes.Criteria.equals('internal', false));
    streamCriteria.addSorting(data.Classes.Criteria.sort('name', 'ASC'));

    const categoryCriteria = new data.Classes.Criteria(1, 500);
    categoryCriteria.addFilter(data.Classes.Criteria.equals('type', 'page'));
    categoryCriteria.addSorting(data.Classes.Criteria.sort('name', 'ASC'));

    const [streams, categories] = await Promise.all([
        productStreamRepo.search(streamCriteria),
        categoryRepo.search(categoryCriteria),
    ]);

    const nextStreams: SelectOption[] = [];
    streams?.forEach((stream) => {
        const name = stream.translated?.name || stream.name || stream.id;
        entityNames.value[`product_stream:${stream.id}`] = name;
        nextStreams.push({ id: stream.id, value: stream.id, label: name });
    });
    productStreamOptions.value = nextStreams;

    const nextCategories: SelectOption[] = [];
    categories?.forEach((category) => {
        const name = category.translated?.name || category.name || category.id;
        const crumb =
            Array.isArray(category.breadcrumb) && category.breadcrumb.length > 1
                ? category.breadcrumb.join(' / ')
                : name;
        entityNames.value[`category:${category.id}`] = name;
        nextCategories.push({ id: category.id, value: category.id, label: crumb });
    });
    categoryOptions.value = nextCategories;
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
            loadOptions(),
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
        class="wf-pgt-config__loading"
        role="status"
        aria-busy="true"
    >
        <MtLoader :backdrop="false" />
    </div>

    <div
        v-else
        class="wf-pgt-config"
    >
        <MtTabs
            :default-item="DEFAULT_TAB"
            :items="tabItems"
            @new-item-active="onTabChange"
        />

        <KeepAlive>
            <component
                :is="activeTabDefinition.component"
                v-bind="activeTabDefinition.getProps()"
                @update:config="onConfigUpdate"
            />
        </KeepAlive>
    </div>
</template>

<style scoped>
.wf-pgt-config__loading {
    position: relative;
    min-height: var(--wf-pgt-config-loading-min-height, var(--scale-size-160));
}

.wf-pgt-config {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-config-gap, var(--scale-size-40));
    padding-block-start: var(--wf-pgt-config-padding-top, var(--scale-size-4));
    padding-inline: var(--wf-pgt-config-padding-inline, var(--scale-size-2));
    padding-block-end: var(--wf-pgt-config-padding-bottom, var(--scale-size-16));
}
</style>
