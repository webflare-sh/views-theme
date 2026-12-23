import { createApp } from 'vue';
import { cms, context, location } from '@shopware-ag/meteor-admin-sdk';
import { DeviceHelperPlugin } from '@shopware-ag/meteor-component-library';
import '@shopware-ag/meteor-component-library/styles.css';
import '@shopware-ag/meteor-component-library/font.css';
import './styles/base.css';
import App from './App.vue';
import { i18n, initI18n } from './i18n';
import {
    ELEMENT_NAME as PRODUCT_GROUPS_TAB_ELEMENT_NAME,
    getDefaultConfig as getProductGroupsTabDefaultConfig,
} from './cms/product-groups-tab/types';
import {
    ELEMENT_NAME as CATEGORIES_OVERVIEW_ELEMENT_NAME,
    getDefaultConfig as getCategoriesOverviewDefaultConfig,
} from './cms/categories-overview/types';
import {
    ELEMENT_NAME as NEWSLETTER_ELEMENT_NAME,
    getDefaultConfig as getNewsletterDefaultConfig,
} from './cms/newsletter/types';
import {
    ELEMENT_NAME as FEATURE_ITEMS_ELEMENT_NAME,
    getDefaultConfig as getFeatureItemsDefaultConfig,
} from './cms/feature-items/types';
import {
    ELEMENT_NAME as SLIDER_ELEMENT_NAME,
    getDefaultConfig as getSliderDefaultConfig,
} from './cms/slider/types';

async function registerExtensions(): Promise<void> {
    await cms.registerCmsElement({
        name: PRODUCT_GROUPS_TAB_ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.productGroupsTab.label',
        defaultConfig: { ...getProductGroupsTabDefaultConfig() },
    });

    await cms.registerCmsElement({
        name: CATEGORIES_OVERVIEW_ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.categoriesOverview.label',
        defaultConfig: { ...getCategoriesOverviewDefaultConfig() },
    });

    await cms.registerCmsElement({
        name: NEWSLETTER_ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.newsletter.label',
        defaultConfig: { ...getNewsletterDefaultConfig() },
    });

    await cms.registerCmsElement({
        name: FEATURE_ITEMS_ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.featureItems.label',
        defaultConfig: { ...getFeatureItemsDefaultConfig() },
    });

    await cms.registerCmsElement({
        name: SLIDER_ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.slider.label',
        defaultConfig: { ...getSliderDefaultConfig() },
    });
}

if (location.is(location.MAIN_HIDDEN)) {
    document.getElementById('app')?.replaceChildren();
    void registerExtensions();
} else {
    void Promise.all([context.syncTheme(), initI18n()]).then(() => {
        createApp(App).use(i18n).use(DeviceHelperPlugin).mount('#app');
    });
}
