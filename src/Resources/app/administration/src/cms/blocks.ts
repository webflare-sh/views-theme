const PRODUCT_GROUPS_TAB_PREVIEW_SVG = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 140" fill="none">
  <rect width="320" height="140" rx="6" fill="#F9FAFB"/>
  <rect x="116" y="14" width="88" height="8" rx="4" fill="#52667A"/>
  <rect x="92" y="32" width="38" height="5" rx="2.5" fill="#189EFF"/>
  <rect x="141" y="32" width="38" height="5" rx="2.5" fill="#D1D9E0"/>
  <rect x="190" y="32" width="38" height="5" rx="2.5" fill="#D1D9E0"/>
  <path d="M22 76l-5 5 5 5" stroke="#758CA3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  <path d="M298 76l5 5-5 5" stroke="#758CA3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
  <rect x="36" y="48" width="76" height="62" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="44" y="56" width="60" height="32" rx="3" fill="#E6ECF1"/>
  <rect x="44" y="94" width="44" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="122" y="48" width="76" height="62" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="130" y="56" width="60" height="32" rx="3" fill="#E6ECF1"/>
  <rect x="130" y="94" width="44" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="208" y="48" width="76" height="62" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="216" y="56" width="60" height="32" rx="3" fill="#E6ECF1"/>
  <rect x="216" y="94" width="44" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="124" y="120" width="72" height="10" rx="5" fill="#189EFF"/>
</svg>`;

const CATEGORIES_OVERVIEW_PREVIEW_SVG = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 140" fill="none">
  <rect width="320" height="140" rx="6" fill="#F9FAFB"/>
  <rect x="24" y="16" width="96" height="8" rx="4" fill="#52667A"/>
  <rect x="24" y="36" width="62" height="84" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="30" y="42" width="50" height="54" rx="3" fill="#E6ECF1"/>
  <rect x="30" y="104" width="38" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="94" y="36" width="62" height="84" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="100" y="42" width="50" height="54" rx="3" fill="#E6ECF1"/>
  <rect x="100" y="104" width="38" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="164" y="36" width="62" height="84" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="170" y="42" width="50" height="54" rx="3" fill="#E6ECF1"/>
  <rect x="170" y="104" width="38" height="6" rx="3" fill="#B3BFCC"/>
  <rect x="234" y="36" width="62" height="84" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="240" y="42" width="50" height="54" rx="3" fill="#E6ECF1"/>
  <rect x="240" y="104" width="38" height="6" rx="3" fill="#B3BFCC"/>
</svg>`;

const NEWSLETTER_PREVIEW_SVG = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 320 140" fill="none">
  <rect width="320" height="140" rx="6" fill="#F9FAFB"/>
  <rect x="24" y="32" width="92" height="8" rx="4" fill="#52667A"/>
  <rect x="24" y="52" width="128" height="5" rx="2.5" fill="#B3BFCC"/>
  <rect x="24" y="63" width="108" height="5" rx="2.5" fill="#B3BFCC"/>
  <rect x="24" y="84" width="88" height="22" rx="4" fill="#FFFFFF" stroke="#D1D9E0"/>
  <rect x="32" y="93" width="44" height="4" rx="2" fill="#D1D9E0"/>
  <rect x="118" y="84" width="34" height="22" rx="4" fill="#189EFF"/>
  <rect x="172" y="20" width="124" height="100" rx="4" fill="#E6ECF1"/>
  <circle cx="248" cy="52" r="8" fill="#B3BFCC"/>
  <path d="M188 100l32-42 22 28 14-16 24 30Z" fill="#B3BFCC"/>
</svg>`;

function toSvgDataUrl(svg: string): string {
    return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`;
}

// Shopware 6.7's Meteor SDK `cmsRegisterBlock` handler hardcodes `name: 'app-renderer'`
// in `cms.init.ts`, so calling it more than once overwrites the previous block in
// `cmsService.blockRegistry`. Registering the blocks here gives each block a unique name
// while keeping all element UIs in the Meteor App (`cms.registerCmsElement`).
const cmsService = Shopware.Service('cmsService');

const VIEWS_THEME_BLOCKS = [
    {
        name: 'views-product-groups-tab',
        label: 'viewsTheme.sw-cms.blocks.productGroupsTab.label',
        previewImage: toSvgDataUrl(PRODUCT_GROUPS_TAB_PREVIEW_SVG),
    },
    {
        name: 'views-categories-overview',
        label: 'viewsTheme.sw-cms.blocks.categoriesOverview.label',
        previewImage: toSvgDataUrl(CATEGORIES_OVERVIEW_PREVIEW_SVG),
    },
    {
        name: 'views-newsletter',
        label: 'viewsTheme.sw-cms.blocks.newsletter.label',
        previewImage: toSvgDataUrl(NEWSLETTER_PREVIEW_SVG),
    },
] as const;

for (const block of VIEWS_THEME_BLOCKS) {
    cmsService.registerCmsBlock({
        name: block.name,
        label: block.label,
        category: 'commerce',
        component: 'sw-cms-block-app-renderer',
        previewComponent: 'sw-cms-block-app-preview-renderer',
        previewImage: block.previewImage,
        defaultConfig: {
            marginBottom: '20px',
            marginTop: '20px',
            marginLeft: '',
            marginRight: '',
            sizingMode: 'boxed',
            customFields: {
                appBlockName: block.name,
                slotLayout: {
                    grid: 'auto / minmax(0, 1fr)',
                },
            },
        },
        slots: {
            content: {
                type: block.name,
            },
        },
    });
}
