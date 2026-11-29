import template from './sw-cms-el-config-product-description-reviews.html.twig';

interface SelectOption {
    value: string;
    label: string;
}

const { Component } = Shopware;

Component.override('sw-cms-el-config-product-description-reviews', {
    template,

    computed: {
        appearanceOptions(): SelectOption[] {
            return [
                {
                    value: 'tabs',
                    label: this.$t('viewsTheme.sw-cms.elements.productDescriptionReviews.config.appearance.tabs'),
                },
                {
                    value: 'accordion',
                    label: this.$t('viewsTheme.sw-cms.elements.productDescriptionReviews.config.appearance.accordion'),
                },
            ];
        },
    },
});
