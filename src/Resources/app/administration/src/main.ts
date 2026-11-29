import './extension/sw-cms/sidebar';
import './extension/sw-cms/elements/product-listing';
import './extension/sw-cms/elements/product-description-reviews';

interface ViewsThemeCmsConfig {
    viewsTheme?: {
        source: 'static';
        value: Record<string, unknown>;
    };
}

const { Service } = Shopware;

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
