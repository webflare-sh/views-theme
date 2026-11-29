export const CONFIG_DOMAIN = 'ViewsTheme.config.';

export type ConfigFieldType = 'text' | 'bool' | 'int';

export interface ConfigFieldSchema {
    name: string;
    key: string;
    type: ConfigFieldType;
    labelKey: string;
    defaultValue: string | boolean | number;
    min?: number;
    max?: number;
}

export interface ConfigCardSchema {
    id: string;
    titleKey: string;
    fields: ConfigFieldSchema[];
}

function field(
    name: string,
    type: ConfigFieldType,
    defaultValue: string | boolean | number,
    bounds?: { min?: number; max?: number },
): ConfigFieldSchema {
    return {
        name,
        key: `${CONFIG_DOMAIN}${name}`,
        type,
        labelKey: `viewsTheme.settings.fields.${name}`,
        defaultValue,
        ...bounds,
    };
}

export const SETTINGS_CARDS: ConfigCardSchema[] = [
    {
        id: 'shop-info',
        titleKey: 'viewsTheme.settings.cards.shopInfo',
        fields: [
            field('shopInfoStreet', 'text', ''),
            field('shopInfoZipcode', 'text', ''),
            field('shopInfoCity', 'text', ''),
            field('shopInfoPhone', 'text', ''),
            field('shopInfoEmail', 'text', ''),
        ],
    },
    {
        id: 'variants-grid',
        titleKey: 'viewsTheme.settings.cards.variantsGrid',
        fields: [
            field('variantsGridActive', 'bool', false),
            field('variantsGridRowsPerPage', 'int', 10, { min: 1, max: 100 }),
            field('variantsGridShowPreviewColumn', 'bool', true),
            field('variantsGridShowProductNumberColumn', 'bool', true),
        ],
    },
    {
        id: 'delivery-date',
        titleKey: 'viewsTheme.settings.cards.deliveryDate',
        fields: [
            field('deliveryDateActive', 'bool', false),
            field('deliveryDateCustomFieldKey', 'text', 'preferred_delivery_date'),
            field('deliveryDateMaxDays', 'int', 30, { min: 1, max: 365 }),
        ],
    },
    {
        id: 'checkout',
        titleKey: 'viewsTheme.settings.cards.checkout',
        fields: [
            field('checkoutArrivalDateActive', 'bool', true),
            field('checkoutShippingCalculationActive', 'bool', true),
            field('checkoutPromotionFormActive', 'bool', true),
            field('checkoutRevocationNoticeActive', 'bool', true),
        ],
    },
];

export const ALL_FIELDS: ConfigFieldSchema[] = SETTINGS_CARDS.flatMap((card) => card.fields);
