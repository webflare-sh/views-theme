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
import CollapsibleActions from '../../shared/CollapsibleActions.vue';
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
        class="wf-surface wf-collapsible"
        @update:open="emit('update:open', $event)"
    >
        <div class="wf-row wf-collapsible__header">
            <MtCollapsibleTrigger class="wf-row wf-button-reset wf-collapsible__trigger">
                <MtIcon
                    name="regular-chevron-right-s"
                    size="var(--wf-collapsible-chevron-size, var(--scale-size-10))"
                    class="wf-collapsible__chevron"
                    :class="{ 'is--open': isOpen }"
                />
                <span class="wf-collapsible__title">
                    {{ heading }}
                </span>
            </MtCollapsibleTrigger>

            <CollapsibleActions
                :move-up-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveUp')"
                :move-down-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveDown')"
                :remove-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.remove')"
                :is-first="isFirst"
                :is-last="isLast"
                @move-up="emit('move-up')"
                @move-down="emit('move-down')"
                @remove="emit('remove')"
            />
        </div>

        <MtCollapsibleContent>
            <div class="wf-stack wf-collapsible__fields">
                <MtSelect
                    :model-value="group.sourceType"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.sourceType')"
                    :options="sourceTypeOptions"
                    :hide-clearable-button="true"
                    :enable-search="false"
                    size="small"
                    class="wf-field"
                    @update:model-value="onSourceTypeChange"
                />

                <MtSelect
                    v-if="group.sourceType === 'product_stream'"
                    :model-value="group.productStreamId ?? undefined"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productStream')"
                    :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.productStream')"
                    :options="productStreamOptions"
                    required
                    class="wf-field"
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
                    class="wf-field"
                    @update:model-value="onCategoryChange"
                />

                <MtTextField
                    :model-value="group.name"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.tabName')"
                    :placeholder="tabNamePlaceholder"
                    :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.tabName')"
                    class="wf-field"
                    size="small"
                    @update:model-value="onNameChange"
                />

                <MtSwitch
                    v-if="group.sourceType === 'category'"
                    :model-value="group.showCategoryButton"
                    :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.showCategoryButton')"
                    :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.showCategoryButton')"
                    class="wf-field"
                    @update:model-value="onShowCategoryButtonChange"
                />
            </div>
        </MtCollapsibleContent>
    </MtCollapsible>
</template>

<style scoped src="../../shared/collapsible.css"></style>
