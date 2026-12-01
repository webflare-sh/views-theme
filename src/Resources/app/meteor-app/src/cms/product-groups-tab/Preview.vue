<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';
import { MtIcon } from '@shopware-ag/meteor-component-library';

onMounted(() => {
    location.startAutoResizer();
});

onBeforeUnmount(() => {
    location.stopAutoResizer();
});
</script>

<template>
    <div class="wf-stack wf-pgt-preview">
        <div class="wf-pgt-preview__tabs">
            <span class="is--active"></span>
            <span></span>
            <span></span>
        </div>

        <div class="wf-carousel-grid wf-pgt-preview__carousel">
            <MtIcon
                name="regular-chevron-left"
                size="var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))"
            />
            <div class="wf-stack wf-surface wf-pgt-preview__card">
                <div class="wf-wireframe-media wf-pgt-preview__image"></div>
                <div class="wf-wireframe-line wf-pgt-preview__line"></div>
            </div>
            <MtIcon
                name="regular-chevron-right"
                size="var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))"
            />
        </div>
    </div>
</template>

<style scoped>
.wf-pgt-preview {
    --wf-stack-gap: var(--wf-pgt-preview-gap, var(--scale-size-8));
    padding: var(--wf-pgt-preview-padding, var(--scale-size-8));
}

.wf-pgt-preview__tabs {
    display: flex;
    justify-content: center;
    gap: var(--wf-pgt-preview-tabs-gap, var(--scale-size-8));
}

.wf-pgt-preview__tabs span {
    display: block;
    width: var(--wf-pgt-preview-tab-width, var(--scale-size-24));
    height: var(--wf-pgt-preview-tab-height, var(--scale-size-4));
    border-radius: var(--wf-pgt-preview-tab-border-radius, var(--border-radius-2xs));
    background-color: var(--wf-pgt-preview-tab-bg, var(--color-border-primary-default));

    &.is--active {
        --wf-pgt-preview-tab-bg: var(--color-interaction-primary-default);
    }
}

.wf-pgt-preview__carousel {
    --wf-carousel-grid-columns:
        var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))
        minmax(0, 1fr)
        var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10));
    --wf-carousel-grid-gap: var(--wf-pgt-preview-carousel-gap, var(--scale-size-6));
}

.wf-pgt-preview__card {
    --wf-stack-gap: var(--wf-pgt-preview-card-gap, var(--scale-size-6));
    --wf-surface-border-radius: var(--wf-pgt-preview-card-border-radius, var(--border-radius-xs));
    padding: var(--wf-pgt-preview-card-padding, var(--scale-size-6));
}

.wf-pgt-preview__image {
    height: var(--wf-pgt-preview-image-height, var(--scale-size-40));
}

.wf-pgt-preview__line {
    --wf-wireframe-line-height: var(--wf-pgt-preview-line-height, var(--scale-size-6));
    --wf-wireframe-line-width: var(--wf-pgt-preview-line-width, 65%);
    --wf-wireframe-line-border-radius: var(--wf-pgt-preview-line-border-radius, var(--border-radius-2xs));
}
</style>
