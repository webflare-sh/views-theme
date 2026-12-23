<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';

onMounted(() => location.startAutoResizer());
onBeforeUnmount(() => location.stopAutoResizer());
</script>

<template>
    <div class="wf-row wf-wireframe-media wf-newsletter-preview" aria-hidden="true">
        <div class="wf-stack wf-newsletter-preview__content">
            <div class="wf-wireframe-line wf-newsletter-preview__title"></div>
            <div class="wf-wireframe-line"></div>
            <div class="wf-wireframe-line wf-newsletter-preview__short"></div>
        </div>
        <div class="wf-stack wf-surface wf-newsletter-preview__form">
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
    --wf-wireframe-media-bg: var(--wf-newsletter-preview-bg, var(--color-interaction-primary-pressed));
    --wf-wireframe-media-border-radius: var(--wf-newsletter-preview-radius, var(--border-radius-card));
    --wf-wireframe-line-height: var(--wf-newsletter-preview-line-height, var(--scale-size-4));
    background-image: var(--wf-newsletter-preview-image, linear-gradient(140deg, transparent 50%, var(--color-interaction-primary-hover) 50%));
    padding: var(--wf-newsletter-preview-padding, var(--scale-size-12));
    aspect-ratio: var(--wf-newsletter-preview-ratio, 16 / 7);
}

.wf-newsletter-preview__content {
    --wf-stack-gap: var(--wf-newsletter-preview-content-gap, var(--scale-size-6));
    --wf-wireframe-line-bg: var(--wf-newsletter-preview-content-color, var(--color-static-white));
    flex: 1;
}

.wf-newsletter-preview__title {
    --wf-wireframe-line-height: var(--wf-newsletter-preview-title-height, var(--scale-size-6));
    --wf-wireframe-line-width: var(--wf-newsletter-preview-title-width, 70%);
}

.wf-newsletter-preview__short {
    --wf-wireframe-line-width: var(--wf-newsletter-preview-short-width, 60%);
}

.wf-newsletter-preview__form {
    --wf-stack-gap: var(--wf-newsletter-preview-form-gap, var(--scale-size-6));
    flex: 1;
    padding: var(--wf-newsletter-preview-form-padding, var(--scale-size-8));
}

.wf-newsletter-preview__controls {
    --wf-row-gap: var(--wf-newsletter-preview-controls-gap, var(--scale-size-4));
    --wf-wireframe-line-height: var(--wf-newsletter-preview-button-height, var(--scale-size-12));
    align-items: stretch;
}

.wf-newsletter-preview__field {
    flex: 1;
}

.wf-newsletter-preview__button {
    --wf-wireframe-line-bg: var(--wf-newsletter-preview-button-bg, var(--color-interaction-primary-default));
    --wf-wireframe-line-width: var(--wf-newsletter-preview-button-width, 30%);
}
</style>
