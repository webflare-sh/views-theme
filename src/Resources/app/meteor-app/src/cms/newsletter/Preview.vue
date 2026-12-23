<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';

onMounted(() => location.startAutoResizer());
onBeforeUnmount(() => location.stopAutoResizer());
</script>

<template>
    <div class="wf-row wf-surface wf-newsletter-preview" aria-hidden="true">
        <div class="wf-stack wf-newsletter-preview__content">
            <div class="wf-wireframe-line wf-newsletter-preview__title"></div>
            <div class="wf-wireframe-line"></div>
            <div class="wf-wireframe-line wf-newsletter-preview__short"></div>
        </div>
        <div class="wf-stack wf-newsletter-preview__panel">
            <div class="wf-wireframe-line wf-newsletter-preview__short"></div>
            <div class="wf-row wf-newsletter-preview__controls">
                <div class="wf-surface wf-newsletter-preview__field"></div>
                <div class="wf-wireframe-line wf-newsletter-preview__button"></div>
            </div>
            <div class="wf-wireframe-line"></div>
        </div>
    </div>
</template>

<style scoped>
.wf-newsletter-preview {
    --wf-row-gap: var(--wf-newsletter-preview-gap, var(--scale-size-0));
    --wf-surface-bg: var(--wf-newsletter-preview-bg, var(--color-background-tertiary-default));
    --wf-surface-border-radius: var(--wf-newsletter-preview-radius, var(--border-radius-card));
    --wf-wireframe-line-height: var(--wf-newsletter-preview-line-height, var(--scale-size-4));
    align-items: stretch;
    overflow: hidden;
    aspect-ratio: var(--wf-newsletter-preview-ratio, 16 / 7);
}

.wf-newsletter-preview__content,
.wf-newsletter-preview__panel {
    --wf-stack-gap: var(--wf-newsletter-preview-column-gap, var(--scale-size-6));
    flex: 1;
    justify-content: center;
    padding: var(--wf-newsletter-preview-column-padding, var(--scale-size-12));
}

.wf-newsletter-preview__title {
    --wf-wireframe-line-bg: var(--wf-newsletter-preview-title-bg, var(--color-text-secondary-default));
    --wf-wireframe-line-height: var(--wf-newsletter-preview-title-height, var(--scale-size-6));
    --wf-wireframe-line-width: var(--wf-newsletter-preview-title-width, 70%);
}

.wf-newsletter-preview__short {
    --wf-wireframe-line-width: var(--wf-newsletter-preview-short-width, 60%);
}

.wf-newsletter-preview__panel {
    --wf-wireframe-line-bg: var(--wf-newsletter-preview-panel-color, var(--color-static-white));
    background: var(--wf-newsletter-preview-panel-bg, linear-gradient(140deg, var(--color-interaction-primary-pressed) 50%, var(--color-interaction-primary-hover) 50%));
}

.wf-newsletter-preview__controls {
    --wf-row-gap: var(--wf-newsletter-preview-controls-gap, var(--scale-size-4));
    --wf-wireframe-line-height: var(--wf-newsletter-preview-button-height, var(--scale-size-12));
    align-items: stretch;
}

.wf-newsletter-preview__field {
    --wf-surface-bg: var(--wf-newsletter-preview-field-bg, var(--color-static-white));
    --wf-surface-border-radius: var(--wf-newsletter-preview-field-radius, var(--border-radius-xs));
    flex: 1;
}

.wf-newsletter-preview__button {
    --wf-wireframe-line-width: var(--wf-newsletter-preview-button-width, 30%);
}
</style>
