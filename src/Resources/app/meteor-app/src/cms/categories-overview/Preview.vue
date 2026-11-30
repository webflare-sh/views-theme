<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';

onMounted(() => {
    location.startAutoResizer();
});

onBeforeUnmount(() => {
    location.stopAutoResizer();
});
</script>

<template>
    <div class="wf-stack wf-co-preview">
        <div class="wf-wireframe-line wf-co-preview__title"></div>

        <div class="wf-co-preview__grid">
            <div
                v-for="slot in 3"
                :key="slot"
                class="wf-stack wf-surface wf-co-preview__card"
            >
                <div class="wf-wireframe-media wf-co-preview__image"></div>
                <div class="wf-wireframe-line wf-co-preview__line"></div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.wf-co-preview {
    --wf-stack-gap: var(--wf-co-preview-gap, var(--scale-size-8));
    padding: var(--wf-co-preview-padding, var(--scale-size-8));
}

.wf-co-preview__title {
    --wf-wireframe-line-width: var(--wf-co-preview-title-width, 45%);
    --wf-wireframe-line-height: var(--wf-co-preview-title-height, var(--scale-size-6));
    --wf-wireframe-line-border-radius: var(--wf-co-preview-title-border-radius, var(--border-radius-2xs));
}

.wf-co-preview__grid {
    display: grid;
    grid-template-columns: repeat(var(--wf-co-preview-columns, 3), minmax(0, 1fr));
    gap: var(--wf-co-preview-grid-gap, var(--scale-size-6));
}

.wf-co-preview__card {
    --wf-stack-gap: var(--wf-co-preview-card-gap, var(--scale-size-6));
    --wf-surface-border-radius: var(--wf-co-preview-card-border-radius, var(--border-radius-xs));
    padding: var(--wf-co-preview-card-padding, var(--scale-size-4));
}

.wf-co-preview__image {
    height: var(--wf-co-preview-image-height, var(--scale-size-28));
}

.wf-co-preview__line {
    --wf-wireframe-line-height: var(--wf-co-preview-line-height, var(--scale-size-4));
    --wf-wireframe-line-width: var(--wf-co-preview-line-width, 75%);
    --wf-wireframe-line-border-radius: var(--wf-co-preview-line-border-radius, var(--border-radius-2xs));
}
</style>
