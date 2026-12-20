# Buy container

Theme-owned PDP / CMS buy-box UI. Core includes `component/buy-widget/buy-widget.html.twig`; the theme bridge mounts UX `Product:BuyContainer`.

SEO structured data is page-level JSON-LD only (no buy-box microdata). See [SEO and meta](seo.md).

## Ownership

| Piece | Responsibility |
|-------|----------------|
| Storefront bridge | `storefront/component/buy-widget/buy-widget.html.twig` — thin `sw_extends`; mounts `Product:BuyContainer` |
| CMS element bridge | `storefront/element/cms-element-buy-box.html.twig` — keeps the core outer `cms-element-buy-box` div; mounts `Cms:BuyBox` |
| `Cms:BuyBox` | CMS buy box shell: reads the element config (`showProductHeader`, alignment), mounts `Product:BuyContainer`, swaps its content after a variant switch |
| `Product:BuyContainer` | Class-backed buy shell: gates + composition. Root keeps the magnifier class |
| `Product:Header` | Manufacturer + name + SKU + Rating (in container when `showHeader`) |
| `Product:Manufacturer` | Brand name text only. `Product:Header` mounts it only when the product has a manufacturer name |
| `Product:SKU` | Product number + label. `Product:Header` mounts it only when `showSku` and the product has a number. BuyContainer passes `showSku` from the `productDetailProductNumberActive` plugin option |
| `Product:Rating` | Rating summary (via Header; self-gated `visible`). The count is a `Product:Rating:Link` to the reviews tab |
| `Product:Prices` | Price stack shell: Tiered + Price + purchase unit + Tax |
| `Product:Price` / `Price:Tiered` / `Price:Tax` / `Product:PurchaseUnit` | Leaves (parent-mounted by Prices) |
| `Product:DeliveryInformation` | Delivery status line (same states and order as core `delivery-information.html.twig`) |
| `Product:Action:Buy` | Add-to-cart form → cart drawer bus |
| `Product:Action:Unavailable` | Buy slot content when the product is not buyable. Shows the restock hint (truck icon) when one applies (never for closeout products); otherwise it renders nothing, like core |
| `Product:Actions` | Secondary actions shell (wishlist, …) |
| `Product:GaranLabel` | EU GARAN guarantee label when the product has one. See [GARAN label](garan-label.md) |
| `Product:Action:Wishlist` | Wishlist toggle (via Actions) |
| `VariantsGrid:Container` | Multi-variant grid when config + extension present |
| `Product:Configurator` | Variant groups when not using the variants grid. See [Configurator](configurator.md) |
| `ProductPageSubscriber` | Attaches `page.extensions.viewsTheme.variantsGrid` on PDP |

The CMS element bridge keeps the core outer classes (`cms-element-buy-box`, `has-vertical-alignment`). Everything inside it is theme-owned.

## Wire-up

On the initial CMS render, `Cms:BuyBox` reads the element config and mounts `Product:BuyContainer` directly. Variant switches and other core buy-widget includes use the bridge below.

Variant switch:

- Product detail page (`pageType` is `product_detail`, or no `elementId`): the configurator navigates to the variant URL from `frontend.detail.switch`
- CMS buy box on any other page (for example a landing page): the configurator calls `frontend.cms.buybox.switch`, which renders the buy widget for the new variant. `Cms:BuyBox` swaps its content in place and remounts the components, so the shopper stays on the page. See [Configurator](configurator.md#cms-buy-box-mode)

```twig
{# storefront/component/buy-widget/buy-widget.html.twig #}
{% sw_extends '@Storefront/storefront/component/buy-widget/buy-widget.html.twig' %}

{% block buy_widget %}
    {% if product %}
        {% set variantsGrid = null %}
        {% if page is defined and page.extensions.viewsTheme is defined %}
            {% set variantsGrid = page.extensions.viewsTheme.variantsGrid|default(null) %}
        {% endif %}

        {% set showHeader = showHeader ?? product.extensions.viewsTheme.showHeader ?? true %}

        <twig:ViewsTheme:Product:BuyContainer
            :product="product"
            :configuratorSettings="configuratorSettings|default(null)"
            :totalReviews="totalReviews|default(0)"
            :elementId="elementId|default(null)"
            :pageType="pageType|default(null)"
            :variantsGrid="variantsGrid"
            :showHeader="showHeader"
        />
    {% endif %}
{% endblock %}
```

This is an intentional **new** `views/storefront/` bridge (same role as product card → [Product box](product-box.md)). Do not add further storefront buy-widget files; extend UX under `components/Product/BuyContainer*`.

### Buy widget root

Root keeps the core buy-widget class. The magnifier plugin uses `js-magnifier-zoom-image-container` on the same node (`BuyContainer.cva.twig`).

```html
class="… product-detail-buy"           {# no elementId #}
class="… product-detail-buy-{elementId}" {# CMS buy-box #}
```

`rootElementClass` is derived on the class component. The magnifier plugin selects `js-magnifier-zoom-image-container`.

## CMS buy box option

The core buy box element gets a theme option in the administration: "Show product header" / "Produkt-Header anzeigen", stored as `config.viewsTheme.value.showProductHeader`, default on. When off, the buy box omits `Product:Header`: name, product number, and rating. Existing elements without the value behave as on. Other themes ignore it.

On `SwitchBuyBoxVariantEvent`, `BuyBoxVariantSwitchSubscriber` asks `BuyBoxHeaderResolver` to load the slot through `cms_slot.repository` with the event context. The resolver reads `getEntities()->first()` and prefers translated config over stored config. Missing or invalid IDs and missing slots keep the header visible. Only an explicit `false` hides it.

The subscriber updates `product.extensions.viewsTheme.showHeader` without replacing other values in the extension. The bridge gives an explicit non-null `showHeader` priority over the extension. The component takes only `SalesChannelContextAccessor` and `SystemConfigService` in its constructor (#222).

## Composition

```
Product:BuyContainer (class VM)
├─ header → Product:Header (when showHeader)
│    ├─ manufacturer → Product:Manufacturer (when name)
│    ├─ name → Product:Name (PDP: h1, no link via name:*)
│    ├─ sku → Product:SKU (when number)
│    └─ rating → Product:Rating (when visible)
│         ├─ Review:Rating
│         └─ label → Product:Rating:Link (when reviewsTabId)
├─ prices → Product:Prices
│    ├─ Product:Price:Tiered (when multi-tier)
│    ├─ Product:Price
│    ├─ Product:PurchaseUnit (when the product has a purchase unit)
│    └─ Product:Price:Tax (when showTaxNote)
├─ delivery → Product:DeliveryInformation
├─ configurator → Product:Configurator (when parent + settings and not variants grid)
├─ buy
│    ├─ VariantsGrid:Container  XOR
│    ├─ Product:Action:Buy  XOR
│    └─ Product:Action:Unavailable  (active but not buyable)
├─ actions → Product:Actions (when showActions)
│    └─ Product:Action:Wishlist (when wishlistEnabled)
└─ garan → Product:GaranLabel (inline show/hide when the product has a guarantee)
```

## Props

### `Product:BuyContainer` (class-backed)

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | required | `SalesChannelProductEntity` |
| `configuratorSettings` | `null` | Grouped property settings for `Product:Configurator` |
| `totalReviews` | `0` | Forwarded to Header → `Product:Rating` |
| `elementId` | `null` | CMS element id → root class suffix and configurator id |
| `pageType` | `null` | CMS page type. Forwarded to `Product:Configurator`; anything other than `product_detail` with an `elementId` switches variants in CMS mode |
| `variantsGrid` | `null` | From `page.extensions.viewsTheme.variantsGrid` (bridge) |
| `showHeader` | `true` | Boolean supplied by the caller. Controls the entire `Product:Header` (name, product number, rating) |
| `showPrice` | `true` | PHP default only — Twig forces XOR from `calculatedPrices` (see below) |
| `showTieredPrices` | `true` | PHP default only — Twig forces XOR from `calculatedPrices` (see below) |
| `showTaxNote` | `true` | Forwarded to `Product:Prices` |
| `showBuyForm` | `true` | Mount `Product:Action:Buy` when not variants grid |
| `showActions` | `true` | Mount `Product:Actions` |
| `showReviews` | `true` | Forwarded to Header → `Product:Rating` |
| `showDelivery` | `true` | `Product:DeliveryInformation` |
| `showConfigurator` | `true` | `Product:Configurator` when applicable |
| `cva` | `{}` | Multi-slot via `BuyContainer.cva.twig` |

### Derived (BuyContainer VM)

| Field | Source |
|-------|--------|
| `rootElementClass` | `product-detail-buy` or `product-detail-buy-{elementId}` |
| `showProductNumber` | Plugin option `ViewsTheme.config.productDetailProductNumberActive`; unset counts as on. Passed to Header as `showSku` |
| `productActive` | `product.active` |
| `useVariantsGrid` | config `variantsGridActive` ∧ `variantsGrid` is a `VariantsGrid` struct (attached only when the product has visible variants) |
| `showBuyFormBlock` | active ∧ available ∧ `calculatedMaxPurchase > 0` ∧ `showBuyForm` ∧ not variants grid |
| `showUnavailableBlock` | active ∧ `showBuyForm` ∧ not variants grid ∧ not (available ∧ `calculatedMaxPurchase > 0`). Mounts `Product:Action:Unavailable` instead of the buy form |
| `showConfiguratorBlock` | `showConfigurator` ∧ parent ∧ settings ∧ not grid |
| Prices XOR (Twig) | `showPrice` = single/empty `calculatedPrices`; `showTieredPrices` = `count > 1` — caller props are not passed through |

### `Product:Action:Unavailable` (anonymous)

| Prop | Default | Notes |
|------|---------|-------|
| `product` | `null` | Passed by `BuyContainer` |
| `cva` | `{}` | `root`, `alert` |

The message is the restock hint first: `detail.deliveryTimeRestock` (`%count%` and `%restockTime%` = `restockTime`, `%name%` = delivery time name) when `deliveryTime` and `restockTime` are set and `stock < minPurchase`. These are the core conditions for the restock case in `delivery-information.html.twig`; like core, closeout products never show it. The restock message gets the `truck` icon. Otherwise the component renders nothing: like core, the buy slot stays empty, and sold-out closeout products show only `detail.soldOut` ("No longer available") from `Product:DeliveryInformation`.

Nested overrides: `header:…` (incl. `header:manufacturer:…`, `header:name:…`, `header:sku:…`, `header:rating:…`), `prices:…`, `configurator:…` (see [Configurator](configurator.md)), `buy:…`, `unavailable:…` (forwarded to `Product:Action:Unavailable`; `unavailable:alert:…` reaches the Alert), `actions:…` (incl. `actions:wishlist:…`), and DOM nests (`delivery`, …).

### `Product:Header` (anonymous)

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | required | Forwarded to children |
| `showManufacturer` | `true` | Mount manufacturer block |
| `showSku` | `false` | Mount sku block |
| `totalReviews` | `0` | Forwarded to `Product:Rating` |
| `showReviews` | `true` | Forwarded to `Product:Rating` |
| `cva` | `{}` | `Header.cva.twig`: `root`, `manufacturer`, `name`, `sku`, `rating` |

Nests: `manufacturer`, `name` (defaults `showLink: true`, `tag: 'div'`), `sku`, `rating` (`Product:Rating`; self-gated). BuyContainer sets `totalReviews`, `showReviews`, `showSku`, `'name:showLink': false`, `'name:tag': 'h1'`, `'rating:reviewsTabId': 'review-tab-' ~ product.id`.

### `Product:Manufacturer` (anonymous)

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | `null` | Source for name |
| `name` | from manufacturer | Root omitted when empty |
| `tag` | `'div'` | Root element |
| `cva` | `{}` | `Manufacturer.cva.twig`: `root` |

Plain brand name text. No logo/media.

### `Product:SKU` (anonymous)

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | `null` | Source for number |
| `number` | `product.productNumber` | Root omitted when empty |
| `showLabel` | `true` | Mount label nest |
| `label` | `detail.productNumberLabel` | Snippet |
| `cva` | `{}` | `SKU.cva.twig`: `root`, `label`, `value` |

Nests: `label`, `value`. No foot SKU on BuyContainer — only via Header.

### `Product:Actions` (class-backed)

Secondary product actions (not listing Buy/Detail — that is `Product:Box:Actions`). Parent gates mount via BuyContainer `showActions`.

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | required | → `productId` |
| `productId` | derived | From product |
| `wishlistEnabled` | derived | Config ∧ product id — root + wishlist only when true |
| `cva` | `{}` | `Actions.cva.twig`: `root`, `wishlist` |

Nest: `wishlist` (PDP defaults: `showText: true`, `size: 'sm'`).

### `Product:Prices` (class-backed)

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | required | |
| `showPrice` | `true` | → `Product:Price` |
| `showTieredPrices` | `true` | Mount Tiered when `calculatedPrices.count > 1` |
| `showTaxNote` | `true` | Mount `Product:Price:Tax` |
| `cva` | `{}` | `Prices.cva.twig`: `root`, `tiered`, `price`, `purchaseUnit`, `tax` |

Nests: `tiered`, `price`, `purchaseUnit`, `tax`.

The PDP uses `ProductPriceResolver` and keeps the default inline savings in `Product:Price`. [Product cards](product-box.md) show savings on the image badge instead.

- Tiered prices (graduated prices): one row per tier with the unit price, list price and saving per row
- List price: "Regular price" label for screen readers, the struck list price, and the saving as `detail.listPricePercentage` (for example "(20% saved)")
- Regulation price (lowest price in the last 30 days): when the product has one, the theme shows it with its own saving instead of the list price, like core
- "From" prices (variant or tier ranges) never show a struck list price
- Purchase unit: `Product:PurchaseUnit` renders `detail.priceUnitName` ("Content:"), the purchase unit, and the reference price
- List price affixes: the `core.listing.beforeListPriceSnippetKey` / `afterListPriceSnippetKey` settings are rendered around the list price (`Product:Price:Affix`)

### `Product:Rating` (class-backed)

Mounted by `Product:Header` (not BuyContainer). Root omitted when not `visible`.

| Prop / field | Default | Notes |
|--------------|---------|--------|
| `product` | required | |
| `totalReviews` | `0` | |
| `showReviews` | `true` | Caller gate |
| `size` | `'md'` | Forwarded to `Review:Rating` (`sm`/`md`/`lg`); BuyContainer Header always passes `size: 'sm'` |
| `visible` | derived | `showReviews` ∧ config ∧ rating ∧ `totalReviews` |
| `average` | derived | `product.ratingAverage` |
| `reviewsTabId` | `null` | When set, the count renders as `Product:Rating:Link` ("3 reviews", `detail.reviewLinkText`) |
| `cva` | `{}` | `Rating.cva.twig`: `root`, `rating`, `label` |

Nests: `rating` (`Review:Rating`), `label`, `link`. Override via `header:rating:…`.

`Product:Rating:Link` is a plain anchor to the reviews pane (`#{reviewsTabId}-pane`). Its small JS opens the reviews tab (`ViewsTheme:Tabs` `select()`) or accordion item (`ViewsTheme:Accordion` `open()`) and scrolls to it. Without JS, or when no tab is found, the anchor works as a normal link.

### `Product:DeliveryInformation` (anonymous)

| Prop | Default | Notes |
|------|---------|-------|
| `product` | required | |
| `cva` | `{}` | `root`, `indicator`, `text` |

Same states and order as core `delivery-information.html.twig`: inactive, pre-order (release date), available (delivery time and shipping-free note), closeout sold out (`detail.soldOut`), restock. The indicator color uses the CVA `status` variant (`success`, `warning`, `danger`, `info`). No availability microdata.

### Quantity

`Product:Action:Buy` adds a visually hidden description (`component.product.quantitySelect.legend`) and links it to the quantity input with `aria-describedby`, like the core quantity select.

The buy form emits `ViewsTheme:Cart:Add` with its form data and structured product item. The [cart owner](cart-drawer.md#mutation-api) confirms the quantity increase before reporting `add_to_cart`.

## Variants grid

When `ViewsTheme.config.variantsGridActive` and `variantsGrid` is attached (a variant filter may leave the current page without rows; the grid stays mounted):

1. `Product:Configurator` is **not** mounted
2. Single `Product:Action:Buy` is **not** mounted
3. `VariantsGrid:Container` is mounted instead

See [Variants grid](variants-grid.md). Data is attached on PDP by `ProductPageSubscriber`; the bridge forwards it as `variantsGrid`. Variant XHR re-renders may lack `page` — grid then stays off until full navigation.

## Related children

| Child | Doc |
|-------|-----|
| `Product:Action:Buy` | [Product box](product-box.md) (shared API) |
| `Product:Price*` / `Product:Prices` | [Product box](product-box.md) · this page |
| Wishlist | [Wishlist](wishlist.md) |
| Page breadcrumb | [Breadcrumb](breadcrumb.md) (layout / CMS — not in Header) |
| Cart add bus | [Cart drawer](cart-drawer.md) |
| `add_to_cart` | [Google Analytics](analytics.md) |

## Future (out of scope)

- CMS buy-box config toggles for the other show* flags
- `Box:Footer` adopting `Product:Prices`
- Manufacturer logo / CMS manufacturer-logo element

## Key source files

| Area | Path |
|------|------|
| Bridge | `src/Resources/views/storefront/component/buy-widget/buy-widget.html.twig` |
| CMS element bridge | `src/Resources/views/storefront/element/cms-element-buy-box.html.twig` |
| CMS buy box | `src/Resources/views/components/Cms/BuyBox.{html.twig,cva.twig,js}` |
| Admin option | `src/Resources/app/administration/src/extension/sw-cms/elements/buy-box/` |
| Delivery | `src/Resources/views/components/Product/DeliveryInformation.{html.twig,cva.twig,css}` |
| Purchase unit | `src/Resources/views/components/Product/PurchaseUnit.{html.twig,cva.twig}` |
| Rating link | `src/Resources/views/components/Product/Rating/Link.{html.twig,cva.twig,js}` |
| Price logic | `src/Service/ProductPriceResolver.php` |
| Shell | `src/Resources/views/components/Product/BuyContainer.{php,html.twig,cva.twig}` |
| Header | `src/Resources/views/components/Product/Header.{html.twig,cva.twig}` |
| Manufacturer | `src/Resources/views/components/Product/Manufacturer.{html.twig,cva.twig}` |
| SKU | `src/Resources/views/components/Product/SKU.{html.twig,cva.twig}` |
| Prices stack | `src/Resources/views/components/Product/Prices.*` |
| Rating summary | `src/Resources/views/components/Product/Rating.*` |
| Secondary actions | `src/Resources/views/components/Product/Actions.*` |
| Configurator | `src/Resources/views/components/Product/Configurator.*` — [Configurator](configurator.md) |
| Buy action | `src/Resources/views/components/Product/Action/Buy.*` |
| GARAN label | `src/Resources/views/components/Product/GaranLabel.*` — [GARAN label](garan-label.md) |
| Unavailable notice | `src/Resources/views/components/Product/Action/Unavailable.{html.twig,cva.twig}` |
| Variants data | `src/Subscriber/ProductPageSubscriber.php` |
