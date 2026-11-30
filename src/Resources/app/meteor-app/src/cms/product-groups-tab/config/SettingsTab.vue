<script setup lang="ts">
import { computed } from 'vue';
import { MtNumberField, MtSelect, MtTextField } from '@shopware-ag/meteor-component-library';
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

function onElMinWidthChange(value: string): void {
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
    <div class="wf-pgt-settings-tab">
        <MtSelect
            :model-value="config.boxLayout.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.boxLayout')"
            :options="boxLayoutOptions"
            :hide-clearable-button="true"
            :enable-search="false"
            class="wf-pgt-config-tab__field"
            @update:model-value="onBoxLayoutChange"
        />

        <MtTextField
            :model-value="config.elMinWidth.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.elMinWidth')"
            :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.elMinWidth')"
            :help-text="t('viewsTheme.sw-cms.elements.productGroupsTab.config.helpText.elMinWidth')"
            @update:model-value="onElMinWidthChange"
            class="wf-pgt-config-tab__field"
        />

        <MtNumberField
            :model-value="config.productLimit.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.productLimit')"
            number-type="int"
            :min="1"
            :max="50"
            class="wf-pgt-config-tab__field"
            @update:model-value="onProductLimitChange"
        />
    </div>
</template>

<style scoped>
.wf-pgt-settings-tab {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-settings-tab-gap, var(--scale-size-32));
}

.wf-pgt-config-tab__field {
    margin: var(--wf-pgt-config-tab-field-margin, var(--scale-size-0));
    min-height: var(--wf-pgt-config-tab-field-min-height, var(--scale-size-0));
}
</style>
