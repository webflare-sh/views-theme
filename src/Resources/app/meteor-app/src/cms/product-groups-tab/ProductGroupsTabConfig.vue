<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { data, location } from '@shopware-ag/meteor-admin-sdk';
import {
    MtBanner,
    MtButton,
    MtCollapsible,
    MtCollapsibleContent,
    MtCollapsibleTrigger,
    MtIcon,
    MtNumberField,
    MtSelect,
    MtSwitch,
    MtTabs,
    MtTextField,
} from '@shopware-ag/meteor-component-library';
import {
    createGroupId,
    getDatasetId,
    getDefaultConfig,
    normalizeConfig,
    toPlainClone,
    type CmsElementPayload,
    type ProductGroupsTabConfig,
    type ProductGroupsTabGroup,
    type ProductGroupsTabSourceType,
} from './types';
import { t } from '../../i18n';

interface SelectOption<T extends string = string> {
    id: string;
    value: T;
    label: string;
}

const datasetId = getDatasetId();
const activeTab = ref<'content' | 'settings'>('content');
const rawElement = ref<CmsElementPayload>({ config: getDefaultConfig() });
const config = ref<ProductGroupsTabConfig>(getDefaultConfig());

const productStreamOptions = ref<SelectOption[]>([]);
const categoryOptions = ref<SelectOption[]>([]);
const entityNames = ref<Record<string, string>>({});
const openGroups = ref<Record<string, boolean>>({});

const productStreamRepo = data.repository('product_stream');
const categoryRepo = data.repository('category');

let unsubscribe: (() => void) | null = null;

const tabs = computed(() => [
    { name: 'content', label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.tabs.content') },
    { name: 'settings', label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.tabs.settings') },
]);

const sourceTypeOptions = computed<SelectOption<ProductGroupsTabSourceType>[]>(() => [
    {
        id: 'product_stream',
        value: 'product_stream',
        label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.sourceTypes.productStream'),
    },
    {
        id: 'category',
        value: 'category',
        label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.sourceTypes.category'),
    },
]);

const boxLayoutOptions = computed<SelectOption[]>(() => [
    {
        id: 'standard',
        value: 'standard',
        label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.boxLayouts.standard'),
    },
    {
        id: 'image',
        value: 'image',
        label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.boxLayouts.image'),
    },
    {
        id: 'minimal',
        value: 'minimal',
        label: t('viewsTheme.sw-cms.elements.productGroupsTab.config.boxLayouts.minimal'),
    },
]);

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

function onTitleChange(value: string): void {
    config.value.title.value = value;
    pushUpdate();
}

function onAddGroup(): void {
    const id = createGroupId();
    config.value.groups.value.push({
        id,
        sourceType: 'product_stream',
        productStreamId: null,
        categoryId: null,
        name: '',
        showCategoryButton: false,
    });
    openGroups.value[id] = true;
    pushUpdate();
}

function onRemoveGroup(index: number): void {
    const [removed] = config.value.groups.value.splice(index, 1);
    if (removed) {
        delete openGroups.value[removed.id];
    }
    pushUpdate();
}

function onToggleGroupOpen(groupId: string, open: boolean): void {
    openGroups.value[groupId] = open;
}

function onMoveGroup(index: number, delta: number): void {
    const target = index + delta;
    const list = config.value.groups.value;
    if (target < 0 || target >= list.length) {
        return;
    }

    const [moved] = list.splice(index, 1);
    if (!moved) {
        return;
    }

    list.splice(target, 0, moved);
    pushUpdate();
}

function onSourceTypeChange(group: ProductGroupsTabGroup, value: string | string[] | null | undefined): void {
    const sourceType: ProductGroupsTabSourceType = value === 'category' ? 'category' : 'product_stream';
    group.sourceType = sourceType;

    if (sourceType === 'product_stream') {
        group.categoryId = null;
        group.showCategoryButton = false;
    } else {
        group.productStreamId = null;
    }

    pushUpdate();
}

function onProductStreamChange(group: ProductGroupsTabGroup, value: string | string[] | null | undefined): void {
    group.productStreamId = typeof value === 'string' && value !== '' ? value : null;
    pushUpdate();
}

function onCategoryChange(group: ProductGroupsTabGroup, value: string | string[] | null | undefined): void {
    group.categoryId = typeof value === 'string' && value !== '' ? value : null;
    pushUpdate();
}

function onGroupNameChange(group: ProductGroupsTabGroup, value: string): void {
    group.name = value;
    pushUpdate();
}

function onShowCategoryButtonChange(group: ProductGroupsTabGroup, value: boolean): void {
    group.showCategoryButton = value;
    pushUpdate();
}

function onBoxLayoutChange(value: string | string[] | null | undefined): void {
    if (typeof value === 'string') {
        config.value.boxLayout.value = value;
        pushUpdate();
    }
}

function onElMinWidthChange(value: string): void {
    config.value.elMinWidth.value = value;
    pushUpdate();
}

function onProductLimitChange(value: number | null | undefined): void {
    config.value.productLimit.value = typeof value === 'number' && value >= 1 ? Math.min(50, Math.trunc(value)) : 12;
    pushUpdate();
}

function getResolvedEntityName(group: ProductGroupsTabGroup): string {
    if (group.sourceType === 'product_stream' && group.productStreamId) {
        return entityNames.value[`product_stream:${group.productStreamId}`] || '';
    }

    if (group.sourceType === 'category' && group.categoryId) {
        return entityNames.value[`category:${group.categoryId}`] || '';
    }

    return '';
}

function getGroupHeading(group: ProductGroupsTabGroup, index: number): string {
    const customName = group.name.trim();
    if (customName !== '') {
        return customName;
    }

    const resolved = getResolvedEntityName(group);
    if (resolved !== '') {
        return resolved;
    }

    return t('viewsTheme.sw-cms.elements.productGroupsTab.config.groupFallbackTitle', { index: index + 1 });
}

function getTabNamePlaceholder(group: ProductGroupsTabGroup): string {
    const resolved = getResolvedEntityName(group);
    if (resolved !== '') {
        return resolved;
    }

    return t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.tabName');
}

function onTabChange(name: string): void {
    activeTab.value = name === 'settings' ? 'settings' : 'content';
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

    void loadOptions();
});

onBeforeUnmount(() => {
    unsubscribe?.();
    location.stopAutoResizer();
});
</script>

<template>
    <div class="vi-pgt-config">
        <MtBanner
            variant="info"
            class="vi-pgt-config__banner"
        >
            {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.themeOnlyInfo') }}
        </MtBanner>

        <MtTabs
            :default-item="activeTab"
            :items="tabs"
            :small="true"
            @new-item-active="onTabChange"
        />

        <div
            v-if="activeTab === 'content'"
            class="vi-pgt-config__section"
        >
            <MtTextField
                :model-value="config.title.value"
                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.title')"
                :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.title')"
                @update:model-value="onTitleChange"
            />

            <div class="vi-pgt-config__groups-block">
                <span class="vi-pgt-config__groups-label">
                    {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.groups') }}
                </span>

                <div
                    v-if="config.groups.value.length === 0"
                    class="vi-pgt-config__empty"
                >
                    {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.emptyGroups') }}
                </div>

                <MtCollapsible
                    v-for="(group, index) in config.groups.value"
                    :key="group.id"
                    v-slot="{ open }"
                    :open="Boolean(openGroups[group.id])"
                    class="vi-pgt-config__group-card"
                    @update:open="onToggleGroupOpen(group.id, $event)"
                >
                    <div class="vi-pgt-config__group-header">
                        <MtCollapsibleTrigger class="vi-pgt-config__group-trigger">
                            <MtIcon
                                name="regular-chevron-right-xs"
                                size="12px"
                                class="vi-pgt-config__group-chevron"
                                :class="{ 'is--open': open }"
                            />
                            <span class="vi-pgt-config__group-title">
                                {{ getGroupHeading(group, index) }}
                            </span>
                        </MtCollapsibleTrigger>

                        <div class="vi-pgt-config__group-actions">
                            <MtButton
                                variant="secondary"
                                size="x-small"
                                square
                                :disabled="index === 0"
                                :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveUp')"
                                @click="onMoveGroup(index, -1)"
                            >
                                <MtIcon
                                    name="regular-chevron-up-xs"
                                    size="12px"
                                />
                            </MtButton>

                            <MtButton
                                variant="secondary"
                                size="x-small"
                                square
                                :disabled="index === config.groups.value.length - 1"
                                :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveDown')"
                                @click="onMoveGroup(index, 1)"
                            >
                                <MtIcon
                                    name="regular-chevron-down-xs"
                                    size="12px"
                                />
                            </MtButton>

                            <MtButton
                                variant="critical"
                                size="x-small"
                                square
                                ghost
                                :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.remove')"
                                @click="onRemoveGroup(index)"
                            >
                                <MtIcon
                                    name="regular-trash"
                                    size="12px"
                                />
                            </MtButton>
                        </div>
                    </div>

                    <MtCollapsibleContent>
                        <div class="vi-pgt-config__group-fields">
                            <MtSelect
                                :model-value="group.sourceType"
                                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.sourceType')"
                                :options="sourceTypeOptions"
                                :hide-clearable-button="true"
                                :enable-search="false"
                                @update:model-value="onSourceTypeChange(group, $event)"
                            />

                            <MtSelect
                                v-if="group.sourceType === 'product_stream'"
                                :model-value="group.productStreamId ?? undefined"
                                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productStream')"
                                :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.productStream')"
                                :options="productStreamOptions"
                                required
                                @update:model-value="onProductStreamChange(group, $event)"
                            />

                            <MtSelect
                                v-else
                                :model-value="group.categoryId ?? undefined"
                                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.category')"
                                :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.category')"
                                :options="categoryOptions"
                                required
                                @update:model-value="onCategoryChange(group, $event)"
                            />

                            <MtTextField
                                :model-value="group.name"
                                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.tabName')"
                                :placeholder="getTabNamePlaceholder(group)"
                                :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.tabName')"
                                @update:model-value="onGroupNameChange(group, $event)"
                            />

                            <MtSwitch
                                v-if="group.sourceType === 'category'"
                                :model-value="group.showCategoryButton"
                                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.showCategoryButton')"
                                :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.showCategoryButton')"
                                bordered
                                @update:model-value="onShowCategoryButtonChange(group, $event)"
                            />
                        </div>
                    </MtCollapsibleContent>
                </MtCollapsible>

                <div>
                    <MtButton
                        variant="secondary"
                        size="small"
                        @click="onAddGroup"
                    >
                        {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.addGroup') }}
                    </MtButton>
                </div>
            </div>
        </div>

        <div
            v-else
            class="vi-pgt-config__section"
        >
            <MtSelect
                :model-value="config.boxLayout.value"
                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.boxLayout')"
                :options="boxLayoutOptions"
                :hide-clearable-button="true"
                :enable-search="false"
                @update:model-value="onBoxLayoutChange"
            />

            <MtTextField
                :model-value="config.elMinWidth.value"
                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.elMinWidth')"
                :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.elMinWidth')"
                :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.elMinWidth')"
                @update:model-value="onElMinWidthChange"
            />

            <MtNumberField
                :model-value="config.productLimit.value"
                :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productLimit')"
                number-type="int"
                :min="1"
                :max="50"
                @update:model-value="onProductLimitChange"
            />
        </div>
    </div>
</template>

<style scoped>
.vi-pgt-config {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 4px 2px 16px;
}

.vi-pgt-config__section {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.vi-pgt-config__groups-block {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.vi-pgt-config__groups-label {
    font-size: 14px;
    font-weight: 500;
    color: var(--color-text-primary-default);
}

.vi-pgt-config__empty {
    padding: 16px;
    border: 1px dashed var(--color-border-primary-default);
    border-radius: 6px;
    color: var(--color-text-secondary-default);
    font-size: 13px;
    text-align: center;
}

.vi-pgt-config__group-card {
    border: 1px solid var(--color-border-primary-default);
    border-radius: 6px;
    overflow: hidden;
}

.vi-pgt-config__group-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 6px 10px 6px 8px;
    background-color: var(--color-background-primary-default);
}

.vi-pgt-config__group-trigger {
    flex: 1;
    min-width: 0;
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 4px 6px;
    border: 0;
    border-radius: 4px;
    background: transparent;
    color: var(--color-text-primary-default);
    text-align: left;
    cursor: pointer;
}

.vi-pgt-config__group-trigger:focus-visible {
    outline: 2px solid var(--color-border-brand-default);
    outline-offset: 1px;
}

.vi-pgt-config__group-chevron {
    flex-shrink: 0;
    color: var(--color-icon-primary-default);
    transition: transform 0.2s ease;
}

.vi-pgt-config__group-chevron.is--open {
    transform: rotate(90deg);
}

.vi-pgt-config__group-title {
    font-size: 14px;
    font-weight: 600;
    color: var(--color-text-primary-default);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.vi-pgt-config__group-actions {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-shrink: 0;
}

.vi-pgt-config__group-fields {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 14px;
    border-top: 1px solid var(--color-border-primary-default);
}
</style>
