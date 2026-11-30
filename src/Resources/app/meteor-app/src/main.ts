import { createApp } from 'vue';
import { cms, context, location } from '@shopware-ag/meteor-admin-sdk';
import { DeviceHelperPlugin } from '@shopware-ag/meteor-component-library';
import '@shopware-ag/meteor-component-library/styles.css';
import '@shopware-ag/meteor-component-library/font.css';
import './styles/base.css';
import App from './App.vue';
import { i18n, initI18n } from './i18n';
import { ELEMENT_NAME, getDefaultConfig } from './cms/product-groups-tab/types';
import { PRODUCT_GROUPS_TAB_PREVIEW_IMAGE } from './cms/product-groups-tab/preview-image';

async function registerExtensions(): Promise<void> {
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
        slotLayout: { grid: 'auto / minmax(0, 1fr)' },
        previewImage: PRODUCT_GROUPS_TAB_PREVIEW_IMAGE,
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
