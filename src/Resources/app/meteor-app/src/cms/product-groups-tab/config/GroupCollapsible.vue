<script setup lang="ts">
import { computed } from 'vue';
import {
    MtCollapsible,
    MtCollapsibleContent,
    MtCollapsibleTrigger,
    MtIcon,
    MtSelect,
    MtSwitch,
    MtTextField,
} from '@shopware-ag/meteor-component-library';
import type { ProductGroupsTabGroup, ProductGroupsTabSourceType, SelectOption } from '../types';
import GroupCollapsibleActions from './GroupCollapsibleActions.vue';
import { t } from '../../../i18n';

const props = defineProps<{
    group: ProductGroupsTabGroup;
    index: number;
    isFirst: boolean;
    isLast: boolean;
    open: boolean;
    productStreamOptions: SelectOption[];
    categoryOptions: SelectOption[];
    entityNames: Record<string, string>;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
    'update:group': [group: ProductGroupsTabGroup];
    'move-up': [];
    'move-down': [];
    remove: [];
}>();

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

const resolvedEntityName = computed(() => {
    if (props.group.sourceType === 'product_stream' && props.group.productStreamId) {
        return props.entityNames[`product_stream:${props.group.productStreamId}`] || '';
    }

    if (props.group.sourceType === 'category' && props.group.categoryId) {
        return props.entityNames[`category:${props.group.categoryId}`] || '';
    }

    return '';
});

const heading = computed(() => {
    const customName = props.group.name.trim();
    if (customName !== '') {
        return customName;
    }

    if (resolvedEntityName.value !== '') {
        return resolvedEntityName.value;
    }

    return t('viewsTheme.sw-cms.elements.productGroupsTab.config.groupFallbackTitle', { index: props.index + 1 });
});

const tabNamePlaceholder = computed(() => {
    if (resolvedEntityName.value !== '') {
        return resolvedEntityName.value;
    }

    return t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.tabName');
});

function onSourceTypeChange(value: string | string[] | null | undefined): void {
    const sourceType: ProductGroupsTabSourceType = value === 'category' ? 'category' : 'product_stream';

    emit('update:group', {
        ...props.group,
        sourceType,
        ...(sourceType === 'product_stream'
            ? { categoryId: null, showCategoryButton: false }
            : { productStreamId: null }),
    });
}

function onProductStreamChange(value: string | string[] | null | undefined): void {
    emit('update:group', {
        ...props.group,
        productStreamId: typeof value === 'string' && value !== '' ? value : null,
    });
}

function onCategoryChange(value: string | string[] | null | undefined): void {
    emit('update:group', {
        ...props.group,
        categoryId: typeof value === 'string' && value !== '' ? value : null,
    });
}

function onNameChange(value: string): void {
    emit('update:group', {
        ...props.group,
        name: value,
    });
}

function onShowCategoryButtonChange(value: boolean): void {
    emit('update:group', {
        ...props.group,
        showCategoryButton: value,
    });
}
</script>

<template>
    <MtCollapsible
        v-slot="{ open: isOpen }"
        :open="open"
        class="wf-pgt-group"
        @update:open="emit('update:open', $event)"
    >
        <div class="wf-pgt-group__header">
            <MtCollapsibleTrigger class="wf-pgt-group__trigger">
                <MtIcon
                    name="regular-chevron-right-s"
                    size="var(--wf-group-chevron-size, var(--scale-size-10))"
                    class="wf-pgt-group__chevron"
                    :class="{ 'is--open': isOpen }"
                />
                <span class="wf-pgt-group__title">
                    {{ heading }}
                </span>
            </MtCollapsibleTrigger>

            <GroupCollapsibleActions
                :is-first="isFirst"
                :is-last="isLast"
                @move-up="emit('move-up')"
                @move-down="emit('move-down')"
                @remove="emit('remove')"
            />
        </div>

        <MtCollapsibleContent>
            <div class="wf-pgt-group__fields">
                <MtSelect
                    :model-value="group.sourceType"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.sourceType')"
                    :options="sourceTypeOptions"
                    :hide-clearable-button="true"
                    :enable-search="false"
                    size="small"
                    class="wf-pgt-group__field"
                    @update:model-value="onSourceTypeChange"
                />

                <MtSelect
                    v-if="group.sourceType === 'product_stream'"
                    :model-value="group.productStreamId ?? undefined"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productStream')"
                    :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.productStream')"
                    :options="productStreamOptions"
                    required
                    class="wf-pgt-group__field"
                    size="small"
                    @update:model-value="onProductStreamChange"
                />

                <MtSelect
                    v-else
                    :model-value="group.categoryId ?? undefined"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.category')"
                    :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.category')"
                    :options="categoryOptions"
                    required
                    size="small"
                    class="wf-pgt-group__field"
                    @update:model-value="onCategoryChange"
                />

                <MtTextField
                    :model-value="group.name"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.tabName')"
                    :placeholder="tabNamePlaceholder"
                    :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.tabName')"
                    class="wf-pgt-group__field"
                    size="small"
                    @update:model-value="onNameChange"
                />

                <MtSwitch
                    v-if="group.sourceType === 'category'"
                    :model-value="group.showCategoryButton"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.showCategoryButton')"
                    :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.showCategoryButton')"
                    class="wf-pgt-group__field"
                    @update:model-value="onShowCategoryButtonChange"
                />
            </div>
        </MtCollapsibleContent>
    </MtCollapsible>
</template>

<style scoped>
.wf-pgt-group {
    border-width: var(--wf-group-border-width, var(--scale-size-1));
    border-style: solid;
    border-color: var(--wf-group-border-color, var(--color-border-primary-default));
    border-radius: var(--wf-group-border-radius, var(--border-radius-s));
    overflow: hidden;
}

.wf-pgt-group__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--wf-group-header-gap, var(--scale-size-8));
    padding-block: var(--wf-group-header-padding-block, var(--scale-size-6));
    padding-inline-start: var(--wf-group-header-padding-inline-start, var(--scale-size-8));
    padding-inline-end: var(--wf-group-header-padding-inline-end, var(--scale-size-10));
    background-color: var(--wf-group-header-bg, var(--color-background-primary-default));
}

.wf-pgt-group__trigger {
    flex: 1;
    min-width: var(--wf-group-trigger-min-width, var(--scale-size-0));
    display: flex;
    align-items: center;
    gap: var(--wf-group-trigger-gap, var(--scale-size-8));
    padding-block: var(--wf-group-trigger-padding-block, var(--scale-size-4));
    padding-inline: var(--wf-group-trigger-padding-inline, var(--scale-size-6));
    border-width: var(--wf-group-trigger-border-width, var(--scale-size-0));
    border-style: none;
    border-radius: var(--wf-group-trigger-border-radius, var(--border-radius-xs));
    background-color: var(--wf-group-trigger-bg, transparent);
    color: var(--wf-group-trigger-color, var(--color-text-primary-default));
    text-align: left;
    cursor: pointer;

    &:focus-visible {
        outline-width: var(--wf-group-trigger-focus-outline-width, var(--scale-size-2));
        outline-style: solid;
        outline-color: var(--wf-group-trigger-focus-outline-color, var(--color-border-brand-default));
        outline-offset: var(--wf-group-trigger-focus-outline-offset, var(--scale-size-1));
    }
}

.wf-pgt-group__chevron {
    flex-shrink: 0;
    color: var(--wf-group-chevron-color, var(--color-icon-primary-default));
    transform: rotate(var(--wf-group-chevron-rotation, 0deg));
    transition: transform var(--wf-group-chevron-transition-duration, 200ms) ease;

    &.is--open {
        --wf-group-chevron-rotation: 90deg;
    }
}

.wf-pgt-group__title {
    font-size: var(--wf-group-title-font-size, var(--font-size-xs));
    font-weight: var(--wf-group-title-font-weight, var(--font-weight-semibold));
    color: var(--wf-group-title-color, var(--color-text-primary-default));
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wf-pgt-group__fields {
    display: flex;
    flex-direction: column;
    gap: var(--wf-group-fields-gap, var(--scale-size-24));
    padding: var(--wf-group-fields-padding, var(--scale-size-24));
    border-top-width: var(--wf-group-fields-border-width, var(--scale-size-1));
    border-top-style: solid;
    border-top-color: var(--wf-group-fields-border-color, var(--color-border-primary-default));
}

.wf-pgt-group__field {
    margin: var(--wf-group-field-margin, var(--scale-size-0));
    min-height: var(--wf-group-field-min-height, var(--scale-size-0));
}
</style>
