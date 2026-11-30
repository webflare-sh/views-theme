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
    <div class="vi-pgt-preview">
        <div class="vi-pgt-preview__tabs">
            <span class="is--active"></span>
            <span></span>
            <span></span>
        </div>

        <div class="vi-pgt-preview__carousel">
            <MtIcon
                name="regular-chevron-left"
                size="var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))"
            />
            <div class="vi-pgt-preview__card">
                <div class="vi-pgt-preview__image"></div>
                <div class="vi-pgt-preview__line"></div>
            </div>
            <MtIcon
                name="regular-chevron-right"
                size="var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))"
            />
        </div>
    </div>
</template>

<style scoped>
.vi-pgt-preview {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-preview-gap, var(--scale-size-8));
    padding: var(--wf-pgt-preview-padding, var(--scale-size-8));
}

.vi-pgt-preview__tabs {
    display: flex;
    justify-content: center;
    gap: var(--wf-pgt-preview-tabs-gap, var(--scale-size-8));
}

.vi-pgt-preview__tabs span {
    display: block;
    width: var(--wf-pgt-preview-tab-width, var(--scale-size-24));
    height: var(--wf-pgt-preview-tab-height, var(--scale-size-4));
    border-radius: var(--wf-pgt-preview-tab-border-radius, var(--border-radius-2xs));
    background-color: var(--wf-pgt-preview-tab-bg, var(--color-border-primary-default));

    &.is--active {
        --wf-pgt-preview-tab-bg: var(--color-interaction-primary-default);
    }
}

.vi-pgt-preview__carousel {
    display: grid;
    grid-template-columns:
        var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10))
        minmax(0, 1fr)
        var(--wf-pgt-preview-carousel-icon-size, var(--scale-size-10));
    align-items: center;
    gap: var(--wf-pgt-preview-carousel-gap, var(--scale-size-6));
    color: var(--wf-pgt-preview-carousel-color, var(--color-icon-primary-default));
}

.vi-pgt-preview__card {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-preview-card-gap, var(--scale-size-6));
    padding: var(--wf-pgt-preview-card-padding, var(--scale-size-6));
    border-width: var(--wf-pgt-preview-card-border-width, var(--scale-size-1));
    border-style: solid;
    border-color: var(--wf-pgt-preview-card-border-color, var(--color-border-primary-default));
    border-radius: var(--wf-pgt-preview-card-border-radius, var(--border-radius-xs));
    background-color: var(--wf-pgt-preview-card-bg, var(--color-background-primary-default));
}

.vi-pgt-preview__image {
    height: var(--wf-pgt-preview-image-height, var(--scale-size-40));
    border-radius: var(--wf-pgt-preview-image-border-radius, var(--border-radius-xs));
    background-color: var(--wf-pgt-preview-image-bg, var(--color-background-tertiary-default));
}

.vi-pgt-preview__line {
    height: var(--wf-pgt-preview-line-height, var(--scale-size-6));
    width: var(--wf-pgt-preview-line-width, 65%);
    border-radius: var(--wf-pgt-preview-line-border-radius, var(--border-radius-2xs));
    background-color: var(--wf-pgt-preview-line-bg, var(--color-border-primary-default));
}
</style>
