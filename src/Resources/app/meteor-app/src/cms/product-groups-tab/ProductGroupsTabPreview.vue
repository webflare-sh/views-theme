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
                size="10px"
            />
            <div class="vi-pgt-preview__card">
                <div class="vi-pgt-preview__image"></div>
                <div class="vi-pgt-preview__line"></div>
            </div>
            <MtIcon
                name="regular-chevron-right"
                size="10px"
            />
        </div>
    </div>
</template>

<style scoped>
.vi-pgt-preview {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 8px;
}

.vi-pgt-preview__tabs {
    display: flex;
    justify-content: center;
    gap: 8px;
}

.vi-pgt-preview__tabs span {
    display: block;
    width: 24px;
    height: 4px;
    border-radius: 2px;
    background-color: var(--color-border-primary-default);
}

.vi-pgt-preview__tabs span.is--active {
    background-color: var(--color-interaction-primary-default);
}

.vi-pgt-preview__carousel {
    display: grid;
    grid-template-columns: 10px minmax(0, 1fr) 10px;
    align-items: center;
    gap: 6px;
    color: var(--color-icon-primary-default);
}

.vi-pgt-preview__card {
    display: flex;
    flex-direction: column;
    gap: 6px;
    padding: 6px;
    border: 1px solid var(--color-border-primary-default);
    border-radius: 4px;
    background-color: var(--color-background-primary-default);
}

.vi-pgt-preview__image {
    height: 44px;
    border-radius: 3px;
    background-color: var(--color-background-tertiary-default);
}

.vi-pgt-preview__line {
    height: 6px;
    width: 65%;
    border-radius: 3px;
    background-color: var(--color-border-primary-default);
}
</style>
