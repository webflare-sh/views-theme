import template from './sw-cms-el-config-product-listing.html.twig';

interface SelectOption {
    value: string;
    label: string;
}

const { Component } = Shopware;

Component.override('sw-cms-el-config-product-listing', {
    template,

    computed: {
        filterLayoutOptions(): SelectOption[] {
            return [
                {
                    value: 'bar',
                    label: this.$t('viewsTheme.sw-cms.elements.productListing.config.filter.layoutBar'),
                },
                {
                    value: 'stacked',
                    label: this.$t('viewsTheme.sw-cms.elements.productListing.config.filter.layoutStacked'),
                },
            ];
        },
    },
});
