# Google Analytics (GA4)

Shopware's built-in `GoogleAnalytics` plugin tracks ecommerce events from DOM hooks and from the core `AddToCart` plugin. ViewsTheme emits those hooks. It does not ship a second tracking bridge.

The plugin still has to be turned on for the sales channel (tracking id, and cookie consent when the default cookie manager is in use). Events below are the ones that plugin already registers.

## Line items

`Analytics:LineItems` prints core's hidden block when `storefrontAnalytics.isActive()`:

```html
<div class="d-none hidden-line-items-information"
     data-currency data-shipping data-value data-tax>
    <span class="hidden-line-item"
          data-id data-line-item-id data-sku data-name data-quantity
          data-price data-brand data-variant
          data-category-1 … data-category-5></span>
    <span class="hidden-line-item-coupon" data-code></span>
</div>
```

`data-value` is `price.positionPrice` (line items, including promotion discounts, without shipping). On the order success page that is the order's `positionPrice`.

Only line items with `good` are product rows. `data-id` is `productId`, then `referencedId`, then the line item id. `data-line-item-id` is the line item id. `data-price` is `price.unitPrice`. `data-variant` is the option labels joined with `, `. Category names are the first five `payload.categoryNames`.

A line item that is not a good and has `payload.code` is a coupon (`hidden-line-item-coupon`, `data-code`). Automatic promotions have no code and are omitted, so they are not reported as products with a negative price.

`storefrontAnalytics` is a page variable. The cart, confirm, and finish templates pass it into the component. The cart-page and cart-drawer XHR responses load the sales-channel analytics entity and pass the same prop. Without an active config the block is not rendered.

Mounted with the cart on the [cart page](cart-page.md), the [cart drawer](cart-drawer.md) body (the fetched markup, not the pending shell), and [checkout confirm](checkout-confirm.md). The [order success](checkout-success.md) page mounts it with `page.order`.

The root is `data-component="ViewsTheme:Analytics:LineItems"`. Cart page and cart drawer refreshes swap that node, so `.hidden-line-items-information` matches the cart after a promotion, quantity change, or removal without a reload.

`LineItemHelper` reads the first `.hidden-line-items-information` in the document. On the cart page with the drawer open, that is the drawer block.

## Events that use those hooks

| Event | What the theme provides |
|-------|-------------------------|
| `view_cart` | Hidden line items on the cart page. Fires on load when the route is `frontend.checkout.cart.page` |
| `remove_from_cart` | `.line-item-remove-button[data-product-id]` on `LineItem:Remove` (`data-product-id` is the line item id, as in core) plus the hidden block |
| `begin_checkout` | `.begin-checkout-btn` on `Cart:Action:Checkout` (cart page and cart drawer). The cart-page listener binds once, on page load, to that element (`data-component="ViewsTheme:Cart:Action:Checkout"`). A cart-page refresh keeps the same node, so the click still fires |
| `add_shipping_info` | `.shipping-method-input` inside `.shipping-method-radio`, with the method name in `.shipping-method-description strong`. Confirm page only. No shipping radios (digital cart) skips the event, as in core |
| `add_payment_info` | `.payment-method-input` inside `.payment-method-radio`, with the method name in `.payment-method-description strong`. Confirm page only |
| `purchase` | A hidden `.finish-ordernumber[data-order-number]` marker inside the success header, plus the order's hidden line items. Requires `window.trackOrders` (`isTrackOrders()`) |
| `add_to_cart` (by number) | `Cart:AddProductForm` wraps the form in `.cart-add-product-container`. The listener is a native `submit` on `.cart-add-product-container form` and reads `input[name="number"]`. It only runs on the cart page. The form is a full POST |

`checkout_progress` is not registered by core since 6.7.6. No extra markup.

## Add to cart

`Product:Action:Buy` is a `[data-add-to-cart]` form, so the core `AddToCart` plugin mounts and GoogleAnalytics can subscribe to `beforeFormSubmit`.

The theme submits in the capture phase, stops the core handler, and dispatches `beforeFormSubmit` with the form's `FormData` (`@views-theme/modules/analytics/add-to-cart.js`). GoogleAnalytics reads `lineItems[…][id]`, `lineItems[…][quantity]`, `product-name`, and `brand-name` from that `FormData`. The cart request and the drawer stay on `ViewsTheme:Cart:Add`.

The core plugin's `init` still rewrites `redirectTo` to `frontend.cart.offcanvas` and disables `redirectParameters`. `Cart` strips those fields before the XHR. Without JavaScript the plugin never runs, so the no-JS POST keeps the theme's redirect.

The variants grid does not mount `AddToCart`. It posts many line items to its own route; core's event only reports one product id.

Listing and CMS HTML that arrives after the first paint gets a new `AddToCart` instance from Shopware's plugin observer. GoogleAnalytics subscribes again only after core `Listing` fires `Listing/afterRenderResponse`. The theme listing does not use that plugin, so `add_to_cart` on cards inserted by a listing refresh is not tracked.

## Product, listing, and search

| Event | Hook | Theme |
|-------|------|--------|
| `view_item` | JSON-LD `Product` when `JSON_LD_DATA` is on; otherwise schema.org microdata | JSON-LD is core's, unchanged. The theme does not emit Product microdata ([SEO](seo.md)), so `view_item` needs `JSON_LD_DATA` |
| `view_item_list` | `.cms-element-product-listing-wrapper` and `.product-box[data-product-information]` | `Product:Listing` carries the wrapper class. `Product:Box` carries `product-box` and `data-product-information` with `id`, `name`, `brand`, `price`, `sku`. Categories come from `[aria-label="breadcrumb"] .breadcrumb-title` |
| `view_search_results` | `.header-search-input` value on `frontend.search.page` | The search pagelet renders a hidden input with that class and `page.searchTerm`. The header control is a button, not that input |
| `search` | core `SearchWidget` `handleInputEvent` | Not emitted. Suggest uses `Search:Bar`, not `SearchWidget` |

`view_item_list` runs on the first paint. Filter and pagination HTML is theme-owned, so the core `Listing` `Listing/afterRenderResponse` refresh does not run.

## Cart drawer and OffCanvasCart

`view_cart` for the offcanvas, and `begin_checkout` from the drawer, listen for core `OffCanvasCart` (`offCanvasOpened`, and `registerEvents` for later cart edits). The theme drawer is not that plugin, and `data-off-canvas-cart` is not rendered. The drawer still has the hidden line items, the remove button, and `.begin-checkout-btn`, so `remove_from_cart` works while the drawer is open. `begin_checkout` from the cart page does not depend on `OffCanvasCart`.

`window.trackOffcanvasCart` only matters for the offcanvas `view_cart` path.

## Enhanced conversions

On the finish page, when analytics is active, order tracking is on, and enhanced conversions are on, `storefront/page/checkout/finish/index.html.twig` prints the same `gtag('set', 'user_data', { sha256_email_address })` block as core `finish-details.html.twig`, including Gmail and Googlemail dot-stripping before the hash. The block stays in that storefront template because `storefrontAnalytics` is a page variable, and a self-closing component does not receive it.

## Related

- [Cart page](cart-page.md)
- [Cart drawer](cart-drawer.md)
- [Checkout confirm](checkout-confirm.md)
- [Checkout success](checkout-success.md)
- [Buy container](buy-container.md)
- [Product box](product-box.md)
- [Product listing](product-listing.md)
- [Search overlay](search-overlay.md)
- [SEO and meta](seo.md)
- [Extending — limits](../extending.md#limits)
