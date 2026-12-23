<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';

onMounted(() => location.startAutoResizer());
onBeforeUnmount(() => location.stopAutoResizer());
</script>

<template>
    <div class="wf-row wf-newsletter-preview" aria-hidden="true">
        <div class="wf-stack wf-newsletter-preview__content">
            <div class="wf-wireframe-line wf-newsletter-preview__title"></div>
            <div class="wf-wireframe-line"></div>
            <div class="wf-row wf-newsletter-preview__form">
                <div class="wf-surface wf-newsletter-preview__field"></div>
                <div class="wf-wireframe-line wf-newsletter-preview__button"></div>
            </div>
        </div>
        <div class="wf-wireframe-media wf-newsletter-preview__image"></div>
    </div>
</template>

<style scoped>
.wf-newsletter-preview {
    --wf-wireframe-line-height: var(--wf-newsletter-preview-line-height, var(--scale-size-4));
    padding: var(--wf-newsletter-preview-padding, var(--scale-size-8));
}

.wf-newsletter-preview__content {
    --wf-stack-gap: var(--wf-newsletter-preview-content-gap, var(--scale-size-6));
    flex: 1;
}

.wf-newsletter-preview__title {
    --wf-wireframe-line-height: var(--wf-newsletter-preview-title-height, var(--scale-size-6));
    --wf-wireframe-line-width: var(--wf-newsletter-preview-title-width, 70%);
}

.wf-newsletter-preview__form {
    --wf-row-gap: var(--wf-newsletter-preview-form-gap, var(--scale-size-4));
    height: var(--wf-newsletter-preview-form-height, var(--scale-size-12));
}

.wf-newsletter-preview__field {
    flex: 1;
    height: 100%;
}

.wf-newsletter-preview__button {
    --wf-wireframe-line-bg: var(--wf-newsletter-preview-button-bg, var(--color-interaction-primary-default));
    --wf-wireframe-line-width: var(--wf-newsletter-preview-button-width, 30%);
    --wf-wireframe-line-height: 100%;
}

.wf-newsletter-preview__image {
    width: var(--wf-newsletter-preview-image-width, 45%);
    aspect-ratio: var(--wf-newsletter-preview-image-ratio, 4 / 3);
}
</style>
