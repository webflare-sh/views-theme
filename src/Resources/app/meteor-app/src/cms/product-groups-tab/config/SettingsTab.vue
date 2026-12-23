<script setup lang="ts">
import { computed } from 'vue';
import { MtNumberField, MtSelect } from '@shopware-ag/meteor-component-library';
import type { ProductGroupsTabConfig, SelectOption } from '../types';
import { t } from '../../../i18n';

const props = defineProps<{
    config: ProductGroupsTabConfig;
}>();

const emit = defineEmits<{
    'update:config': [config: ProductGroupsTabConfig];
}>();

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

function onBoxLayoutChange(value: string | string[] | null | undefined): void {
    if (typeof value !== 'string') {
        return;
    }

    emit('update:config', {
        ...props.config,
        boxLayout: {
            ...props.config.boxLayout,
            value,
        },
    });
}

function onElMinWidthChange(value: number | null): void {
    emit('update:config', {
        ...props.config,
        elMinWidth: {
            ...props.config.elMinWidth,
            value,
        },
    });
}

function onProductLimitChange(value: number | null | undefined): void {
    const productLimit = typeof value === 'number' && value >= 1 ? Math.min(50, Math.trunc(value)) : 12;

    emit('update:config', {
        ...props.config,
        productLimit: {
            ...props.config.productLimit,
            value: productLimit,
        },
    });
}
</script>

<template>
    <div class="wf-stack wf-tab-panel wf-pgt-settings-tab">
        <MtSelect
            :model-value="config.boxLayout.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.boxLayout')"
            :options="boxLayoutOptions"
            :hide-clearable-button="true"
            :enable-search="false"
            class="wf-field"
            @update:model-value="onBoxLayoutChange"
        />

        <MtNumberField
            :model-value="config.elMinWidth.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.elMinWidth')"
            :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.elMinWidth')"
            :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.elMinWidth')"
            number-type="int"
            :min="1"
            allow-empty
            class="wf-field"
            @update:model-value="onElMinWidthChange"
        >
            <template #suffix>px</template>
        </MtNumberField>

        <MtNumberField
            :model-value="config.productLimit.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productLimit')"
            number-type="int"
            :min="1"
            :max="50"
            class="wf-field"
            @update:model-value="onProductLimitChange"
        />
    </div>
</template>
