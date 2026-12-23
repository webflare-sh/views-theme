<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';
import { MtIcon } from '@shopware-ag/meteor-component-library';

const props = defineProps<{ embedded?: boolean }>();

if (!props.embedded) {
    onMounted(() => location.startAutoResizer());
    onBeforeUnmount(() => location.stopAutoResizer());
}
</script>

<template>
    <div class="wf-carousel-grid wf-surface wf-wireframe-media wf-slider-preview" aria-hidden="true">
        <MtIcon name="regular-chevron-left-s" size="var(--wf-slider-preview-icon-size, var(--scale-size-12))" />
        <div class="wf-stack wf-slider-preview__copy">
            <div class="wf-wireframe-line wf-slider-preview__title"></div>
            <div class="wf-wireframe-line"></div>
            <div class="wf-wireframe-line wf-slider-preview__button"></div>
        </div>
        <MtIcon name="regular-chevron-right-s" size="var(--wf-slider-preview-icon-size, var(--scale-size-12))" />
    </div>
</template>

<style scoped>
.wf-slider-preview {
    padding: var(--wf-slider-preview-padding, var(--scale-size-12));
    aspect-ratio: var(--wf-slider-preview-ratio, 16 / 9);
}

.wf-slider-preview__copy {
    --wf-stack-gap: var(--wf-slider-preview-copy-gap, var(--scale-size-8));
    --wf-wireframe-line-height: var(--wf-slider-preview-copy-height, var(--scale-size-4));
    width: var(--wf-slider-preview-copy-width, 75%);
}

.wf-slider-preview__title {
    --wf-wireframe-line-width: var(--wf-slider-preview-title-width, 80%);
    --wf-wireframe-line-height: var(--wf-slider-preview-title-height, var(--scale-size-8));
    --wf-wireframe-line-bg: var(--wf-slider-preview-title-bg, var(--color-text-secondary-default));
}

.wf-slider-preview__button {
    --wf-wireframe-line-width: var(--wf-slider-preview-button-width, 40%);
    --wf-wireframe-line-height: var(--wf-slider-preview-button-height, var(--scale-size-12));
    --wf-wireframe-line-bg: var(--wf-slider-preview-button-bg, var(--color-interaction-primary-default));
}
</style>
