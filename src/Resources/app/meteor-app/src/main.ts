import { createApp } from 'vue';
import { cms, context, location, ui } from '@shopware-ag/meteor-admin-sdk';
import '@shopware-ag/meteor-component-library/styles.css';
import '@shopware-ag/meteor-component-library/font.css';
import App from './App.vue';
import { initI18n } from './i18n';
import {
    ELEMENT_NAME,
    LOCATION_SETTINGS,
    getDefaultConfig,
} from './cms/product-groups-tab/types';
import { PRODUCT_GROUPS_TAB_PREVIEW_IMAGE } from './cms/product-groups-tab/preview-image';

async function registerExtensions(): Promise<void> {
    await ui.settings.addSettingsItem({
        label: 'viewsTheme.settings.title',
        locationId: LOCATION_SETTINGS,
        icon: 'default-action-settings',
        tab: 'plugins',
        displaySearchBar: true,
        displaySmartBar: true,
    });

    await cms.registerCmsElement({
        name: ELEMENT_NAME,
        label: 'viewsTheme.sw-cms.elements.productGroupsTab.label',
        defaultConfig: { ...getDefaultConfig() },
    });

    await cms.registerCmsBlock({
        name: ELEMENT_NAME,
        category: 'views-theme',
        label: 'viewsTheme.sw-cms.blocks.productGroupsTab.label',
        slots: [{ element: ELEMENT_NAME }],
        slotLayout: { grid: 'auto / auto' },
        previewImage: PRODUCT_GROUPS_TAB_PREVIEW_IMAGE,
    });
}

if (location.is(location.MAIN_HIDDEN)) {
    void registerExtensions();
} else {
    void Promise.all([context.syncTheme(), initI18n()]).then(() => {
        createApp(App).mount('#app');
    });
}
