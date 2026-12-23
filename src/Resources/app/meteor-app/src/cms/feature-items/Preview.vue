<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';

const props = defineProps<{ embedded?: boolean }>();

if (!props.embedded) {
    onMounted(() => location.startAutoResizer());
    onBeforeUnmount(() => location.stopAutoResizer());
}
</script>

<template>
    <div class="wf-row wf-surface wf-feature-items-preview" aria-hidden="true">
        <div v-for="index in 3" :key="index" class="wf-stack wf-feature-items-preview__item">
            <div class="wf-wireframe-media wf-feature-items-preview__media"></div>
            <div class="wf-wireframe-line wf-feature-items-preview__title"></div>
            <div class="wf-wireframe-line"></div>
            <div class="wf-wireframe-line"></div>
        </div>
    </div>
</template>

<style scoped>
.wf-feature-items-preview {
    --wf-row-gap: var(--wf-feature-items-preview-gap, var(--scale-size-16));
    --wf-wireframe-line-height: var(--wf-feature-items-preview-line-height, var(--scale-size-4));
    padding: var(--wf-feature-items-preview-padding, var(--scale-size-16));
}

.wf-feature-items-preview__item {
    --wf-stack-gap: var(--wf-feature-items-preview-item-gap, var(--scale-size-6));
    flex: 1;
    align-items: center;
}

.wf-feature-items-preview__media {
    width: var(--wf-feature-items-preview-media-width, 50%);
    aspect-ratio: var(--wf-feature-items-preview-media-ratio, 1);
    border-radius: var(--wf-feature-items-preview-media-radius, var(--border-radius-round));
}

.wf-feature-items-preview__title {
    --wf-wireframe-line-width: var(--wf-feature-items-preview-title-width, 70%);
    --wf-wireframe-line-height: var(--wf-feature-items-preview-title-height, var(--scale-size-6));
    --wf-wireframe-line-bg: var(--wf-feature-items-preview-title-bg, var(--color-text-secondary-default));
}
</style>
