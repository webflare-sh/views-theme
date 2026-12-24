<script setup lang="ts">
import { computed, type Component } from 'vue';
import { location } from '@shopware-ag/meteor-admin-sdk';
import {
    LOCATION_CONFIG as PGT_LOCATION_CONFIG,
    LOCATION_ELEMENT as PGT_LOCATION_ELEMENT,
    LOCATION_PREVIEW as PGT_LOCATION_PREVIEW,
} from './cms/product-groups-tab/types';
import ProductGroupsTabElement from './cms/product-groups-tab/Element.vue';
import ProductGroupsTabConfig from './cms/product-groups-tab/config/Config.vue';
import ProductGroupsTabPreview from './cms/product-groups-tab/Preview.vue';
import {
    LOCATION_CONFIG as CO_LOCATION_CONFIG,
    LOCATION_ELEMENT as CO_LOCATION_ELEMENT,
    LOCATION_PREVIEW as CO_LOCATION_PREVIEW,
} from './cms/categories-overview/types';
import CategoriesOverviewElement from './cms/categories-overview/Element.vue';
import CategoriesOverviewConfig from './cms/categories-overview/config/Config.vue';
import CategoriesOverviewPreview from './cms/categories-overview/Preview.vue';
import {
    LOCATION_CONFIG as NEWSLETTER_LOCATION_CONFIG,
    LOCATION_ELEMENT as NEWSLETTER_LOCATION_ELEMENT,
    LOCATION_PREVIEW as NEWSLETTER_LOCATION_PREVIEW,
} from './cms/newsletter/types';
import NewsletterElement from './cms/newsletter/Element.vue';
import NewsletterConfig from './cms/newsletter/config/Config.vue';
import NewsletterPreview from './cms/newsletter/Preview.vue';
import {
    LOCATION_CONFIG as FEATURE_ITEMS_LOCATION_CONFIG,
    LOCATION_ELEMENT as FEATURE_ITEMS_LOCATION_ELEMENT,
    LOCATION_PREVIEW as FEATURE_ITEMS_LOCATION_PREVIEW,
} from './cms/feature-items/types';
import FeatureItemsElement from './cms/feature-items/Element.vue';
import FeatureItemsConfig from './cms/feature-items/config/Config.vue';
import FeatureItemsPreview from './cms/feature-items/Preview.vue';
import {
    LOCATION_CONFIG as SLIDER_LOCATION_CONFIG,
    LOCATION_ELEMENT as SLIDER_LOCATION_ELEMENT,
    LOCATION_PREVIEW as SLIDER_LOCATION_PREVIEW,
} from './cms/slider/types';
import SliderElement from './cms/slider/Element.vue';
import SliderConfig from './cms/slider/config/Config.vue';
import SliderPreview from './cms/slider/Preview.vue';

const LOCATION_COMPONENTS: Record<string, Component> = {
    [PGT_LOCATION_ELEMENT]: ProductGroupsTabElement,
    [PGT_LOCATION_CONFIG]: ProductGroupsTabConfig,
    [PGT_LOCATION_PREVIEW]: ProductGroupsTabPreview,
    [CO_LOCATION_ELEMENT]: CategoriesOverviewElement,
    [CO_LOCATION_CONFIG]: CategoriesOverviewConfig,
    [CO_LOCATION_PREVIEW]: CategoriesOverviewPreview,
    [NEWSLETTER_LOCATION_ELEMENT]: NewsletterElement,
    [NEWSLETTER_LOCATION_CONFIG]: NewsletterConfig,
    [NEWSLETTER_LOCATION_PREVIEW]: NewsletterPreview,
    [FEATURE_ITEMS_LOCATION_ELEMENT]: FeatureItemsElement,
    [FEATURE_ITEMS_LOCATION_CONFIG]: FeatureItemsConfig,
    [FEATURE_ITEMS_LOCATION_PREVIEW]: FeatureItemsPreview,
    [SLIDER_LOCATION_ELEMENT]: SliderElement,
    [SLIDER_LOCATION_CONFIG]: SliderConfig,
    [SLIDER_LOCATION_PREVIEW]: SliderPreview,
};

const activeComponent = computed<Component | null>(() => {
    for (const [locationId, component] of Object.entries(LOCATION_COMPONENTS)) {
        if (location.is(locationId)) {
            return component;
        }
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
