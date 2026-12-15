import './cms/blocks';
import './extension/sw-cms/sidebar';
import './extension/sw-cms/elements/product-listing';
import './extension/sw-cms/elements/product-description-reviews';
import './extension/sw-cms/elements/buy-box';

interface ViewsThemeCmsConfig {
    viewsTheme?: {
        source: 'static';
        value: Record<string, unknown>;
    };
}

const { Service, Store } = Shopware;

const settingsItems = Store.get('settingsItems');
type SettingsItemInput = Parameters<typeof settingsItems.addItem>[0];

// Direct link to Shopware's native plugin configuration screen (config.xml).
// Navigating directly from sw.settings.index.* lets sw-extension-config capture
// `from` cleanly so its Back button returns to Settings (or My Extensions when
// opened from there).
settingsItems.addItem({
    group: 'plugins',
    id: 'views-theme-settings',
    name: 'views-theme-settings',
    label: 'viewsTheme.settings.title',
    icon: 'regular-cog',
    privilege: 'system.plugin_maintain',
    to: {
        name: 'sw.extension.config',
        params: {
            namespace: 'ViewsTheme',
        },
    },
} as unknown as SettingsItemInput);

const productListing = Service('cmsService').getCmsElementConfigByName('product-listing');
if (productListing?.defaultConfig) {
    (productListing.defaultConfig as ViewsThemeCmsConfig).viewsTheme = {
        source: 'static',
        value: {
            filterLayout: 'bar',
            showActiveFilters: true,
        },
    };
}

const descriptionReviews = Service('cmsService').getCmsElementConfigByName('product-description-reviews');
if (descriptionReviews?.defaultConfig) {
    (descriptionReviews.defaultConfig as ViewsThemeCmsConfig).viewsTheme = {
        source: 'static',
        value: {
            appearance: 'tabs',
        },
    };
}

const buyBox = Service('cmsService').getCmsElementConfigByName('buy-box');
if (buyBox?.defaultConfig) {
    (buyBox.defaultConfig as ViewsThemeCmsConfig).viewsTheme = {
        source: 'static',
        value: {
            showProductHeader: true,
        },
    };
}
