<script setup lang="ts">
import { computed, type Component } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';
import {
    LOCATION_CONFIG,
    LOCATION_ELEMENT,
    LOCATION_PREVIEW,
} from './cms/product-groups-tab/types';
import ProductGroupsTabElement from './cms/product-groups-tab/Element.vue';
import ProductGroupsTabConfig from './cms/product-groups-tab/config/Config.vue';
import ProductGroupsTabPreview from './cms/product-groups-tab/Preview.vue';

const activeComponent = computed<Component | null>(() => {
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
