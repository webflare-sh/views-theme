<script setup lang="ts">
import { computed, useId } from 'vue';
import { MtText } from '@shopware-ag/meteor-component-library';
import MtSegmentedControl from '@shopware-ag/meteor-component-library/MtSegmentedControl';
import { t } from '../../../i18n';
import { ALIGNMENTS, type SliderItem } from '../types';

const alignment = defineModel<SliderItem['alignment']>({ required: true });
const labelId = useId();
const icons = { start: 'regular-align-left', center: 'regular-align-center', end: 'regular-align-right' };
const actions = computed(() => ALIGNMENTS.map(id => ({
    id,
    label: t('viewsTheme.sw-cms.elements.slider.config.alignment.' + id),
    iconName: icons[id],
    isPressed: alignment.value === id,
    onClick: () => { alignment.value = id; },
})));
</script>

<template>
    <div class="wf-stack wf-alignment-field">
        <MtText :id="labelId" as="span" size="xs">
            {{ t('viewsTheme.sw-cms.elements.slider.config.alignment.label') }}
        </MtText>
        <MtSegmentedControl :actions="actions" role="group" :aria-labelledby="labelId" />
    </div>
</template>

<style scoped>
.wf-alignment-field {
    --wf-stack-gap: var(--wf-alignment-field-gap, var(--scale-size-8));
}
</style>
