import template from './sw-cms-el-config-buy-box.html.twig';
import headerTemplate from './vi-cms-el-config-buy-box-header.html.twig';

const { Component } = Shopware;

// Shared by the 6.7 and the 6.8 (mt-tabs) option tab of the core buy box config.
Component.register('vi-cms-el-config-buy-box-header', {
    template: headerTemplate,

    props: {
        element: {
            type: Object,
            required: true,
        },
    },
});

Component.override('sw-cms-el-config-buy-box', {
    template,
});
