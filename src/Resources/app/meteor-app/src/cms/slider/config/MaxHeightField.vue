<script setup lang="ts">
import { computed } from 'vue';
import { MtNumberField, MtSwitch } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { getInheritedMaxHeight, updateMaxHeight, type MaxHeight, type Viewport } from '../types';

const props = defineProps<{ viewport: Viewport }>();
const heights = defineModel<Record<Viewport, MaxHeight>>({ required: true });
const current = computed(() => heights.value[props.viewport]);
const inherited = computed(() => getInheritedMaxHeight(heights.value, props.viewport));
const placeholder = computed(() => {
    const fallback = inherited.value.value;
    return !current.value.auto && typeof fallback === 'number'
        ? String(fallback)
        : t('viewsTheme.sw-cms.elements.slider.config.noLimit');
});

function setHeight(change: Partial<MaxHeight>): void {
    heights.value = updateMaxHeight(heights.value, props.viewport, change);
}
</script>

<template>
    <div class="wf-stack wf-max-height-field">
        <MtNumberField
            :model-value="current.pixels"
            :label="t('viewsTheme.sw-cms.elements.slider.config.maxHeight') + ' · ' + t('viewsTheme.sw-cms.elements.slider.config.' + viewport)"
            :placeholder="placeholder"
            :disabled="current.auto"
            number-type="int"
            :min="1"
            allow-empty
            class="wf-field"
            @update:model-value="setHeight({ pixels: $event })"
        >
            <template v-if="!current.auto || current.pixels !== null" #suffix>px</template>
        </MtNumberField>
        <span v-if="!current.auto && current.pixels === null && inherited.source">
            {{ t('viewsTheme.sw-cms.elements.slider.config.inherited', { viewport: t('viewsTheme.sw-cms.elements.slider.config.' + inherited.source) }) }}
        </span>
        <MtSwitch
            :model-value="current.auto"
            :label="t('viewsTheme.sw-cms.elements.slider.config.autoHeight')"
            class="wf-field"
            @update:model-value="setHeight({ auto: $event })"
        />
    </div>
</template>

<style scoped>
.wf-max-height-field {
    --wf-stack-gap: var(--wf-max-height-field-gap, var(--scale-size-8));
}
</style>
