<script setup lang="ts">
import { computed, type Component } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';
import {
    LOCATION_CONFIG,
    LOCATION_ELEMENT,
    LOCATION_PREVIEW,
    LOCATION_SETTINGS,
} from './cms/product-groups-tab/types';
import ViewsThemeSettings from './settings/ViewsThemeSettings.vue';
import ProductGroupsTabElement from './cms/product-groups-tab/ProductGroupsTabElement.vue';
import ProductGroupsTabConfig from './cms/product-groups-tab/ProductGroupsTabConfig.vue';
import ProductGroupsTabPreview from './cms/product-groups-tab/ProductGroupsTabPreview.vue';

const activeComponent = computed<Component | null>(() => {
    if (location.is(LOCATION_SETTINGS)) {
        return ViewsThemeSettings;
    }

    if (location.is(LOCATION_ELEMENT)) {
        return ProductGroupsTabElement;
    }

    if (location.is(LOCATION_CONFIG)) {
        return ProductGroupsTabConfig;
    }

    if (location.is(LOCATION_PREVIEW)) {
        return ProductGroupsTabPreview;
    }

    return null;
});
</script>

<template>
    <component
        :is="activeComponent"
        v-if="activeComponent"
    />
</template>

<style>
*,
*::before,
*::after {
    box-sizing: border-box;
}

html,
body {
    margin: 0;
    padding: 0;
    font-family: var(--font-family-body, 'Inter', sans-serif);
    color: var(--color-text-primary-default);
    background-color: transparent;
}
</style>
