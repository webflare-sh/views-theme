# Google Analytics and Tag Manager

The theme owns storefront analytics. The `layout_head_javascript_tracking` override mounts `ViewsTheme:Analytics` once in the head for an active sales channel with a nonblank tracking ID. It omits the parent block so `window.gtagActive` stays unset and the core GoogleAnalytics plugin stays inactive. Keep this override in child themes.

The component uses an inert JSON script. Escaping angle brackets prevents content from closing the script. Its co-located entry calls `configure()` in `analytics/ga4.js` on mount and removes its consent listener and pending views on destroy.

## Settings and transport

| Sales channel setting | Effect |
|---|---|
| Active | Required for all events |
| Tracking ID | Trimmed. `G-*` loads the Google tag and sends `gtag('event', name, parameters)`. `GTM-*` loads the Tag Manager container. Other IDs are ignored. |
| Anonymize IP | Boolean `anonymize_ip` in tag settings |
| Track orders | Enables `purchase` on the finish page |
| Enhanced Conversions | Enables a normalized email hash for eligible purchases with explicit advertising consent |
| Track offcanvas cart | Enables drawer `view_cart`. Other drawer events are independent of this setting. |

For GTM, configure the container to handle the event names below. Ecommerce events push `{ ecommerce: null }`, then `{ event: name, ecommerce: parameters }`. Search and account events use `{ event: name, ...parameters }`. Avoid a second installation of the same tag.

## Consent

Consent Mode v2 starts with all four signals denied before configuration. No tag loads or events fire until analytics is granted. The [cookie manager](cookie.md) publishes changes on `CookieConfiguration_Update`. Only keys present in the update change.

| Cookie with value `1` | Component argument | Signals |
|---|---|---|
| `google-analytics-enabled` | `analytics: true` | `analytics_storage` |
| `google-ads-enabled` | `ads: true` | `ad_storage`, `ad_user_data`, `ad_personalization` |

With `useDefaultCookieConsent = false` the same rules apply. An external consent manager can use those cookies and events or call the mounted component on every page and whenever the decision changes. Pass booleans from the current decision.

```js
Shopware.callMethod('ViewsTheme:Analytics', 'updateConsent', { analytics, ads })
```

A grant releases current page and component views once. Components dispose pending snapshots on unmount or replace them on refresh. Actions taken before consent are discarded. Cart and wishlist requests also check that consent held throughout the operation.

The tag uses the `_swag_ga` cookie prefix. Revoking analytics closes the event gate, updates consent, sets the tracking ID’s `ga-disable-` flag, expires `_swag_ga*` and `_gat_gtag*` cookies and clears stored analytics state. A later grant reuses the loaded tag. Revoking ads alone leaves ordinary analytics available. Losing either permission clears user data and the saved click ID. An explicit denial on a new page also clears stored data from an earlier grant.

With both grants the tag can reuse a valid `gclid` from the URL on later pages of this sales channel. The reported page location omits fragments and limits other query parameters to campaign, pagination and sorting fields. The address bar stays untouched.

## Events

| Event | Source and conditions |
|---|---|
| `view_item` | Detail page product, independent of JSON-LD |
| `view_item_list` | Each populated [listing result](product-listing.md), including filter, pagination, sorting and history replacements |
| `select_item` | [Product box](product-box.md) link click or middle click. Includes list ID, name and zero-based position. |
| `add_to_cart` | [Buy form](buy-container.md), listing cards, [variants grid](variants-grid.md) including off-page selections, and [add by number](cart-page.md) |
| `remove_from_cart` | Confirmed removal from the cart page or drawer |
| `view_cart` | Populated cart page and, when enabled, [drawer](cart-drawer.md) opens and refreshes |
| `begin_checkout` | Checkout action on either cart surface, using its current cart |
| `add_shipping_info` | Physical carts on valid [registration](checkout-register.md) submit or [confirmation](checkout-confirm.md) load |
| `add_payment_info` | Selected payment method on confirmation load |
| `purchase` | [Finish page](checkout-success.md) with order tracking, goods and a transaction number. Changed payments are excluded. |
| `search` | [Search bar](search-overlay.md) suggest, submit and View all. Consecutive reports of the same term count once. |
| `view_search_results` | Search results page with a term |
| `add_to_wishlist`, `remove_from_wishlist` | Successful [wishlist](wishlist.md) mutations for guest and account lists |
| `login`, `sign_up` | [Account](account.md) submission followed by a redirect. Sign-up includes guest conversion and excludes guest checkout. Only a pending action name crosses the redirect. |

The serial cart queue compares `cart.json` before and after each consented add or remove. It reports the changed units of requested goods at the confirmed unit price. Failed requests, missing snapshots and zero changes stay silent. A multi-variant add sends one event.

Shipping and payment are counted once per method per checkout in session storage. Beginning checkout or completing a purchase resets the steps. The most recent 100 transaction numbers are retained per sales channel for purchase deduplication. Blocked storage limits persistence across page loads.

## Data

`AnalyticsExtension` uses loaded objects and the current sales channel context without additional queries.

- `vi_analytics_product(product, breadcrumb)` uses the SKU first and falls back to the product ID. It includes price, translated name, brand, variant and up to five category levels from the breadcrumb or loaded associations.
- `vi_analytics_listing(searchResult, listId, listName, breadcrumb, searchTerm)` adds list details and offsets indices by the current page. Selection attribution expires after 30 minutes and is consumed by the first matching detail view, including a variant of the selected parent.
- `vi_analytics_cart(cartOrOrder)` includes goods only. It reports position price, currency, shipping, tax and distinct explicit coupon codes. Automatic promotions affect value. Line payloads supply product and category details. Consented adds retain available category names for up to 100 items per sales channel. Checkout can fill gaps from this data for up to 30 days or until purchase.
- `vi_analytics_page(page, route, analytics)` supplies page views and the registration shipping snapshot. For an eligible Enhanced Conversions purchase it trims and lowercases the email, removes dots from the Gmail or Googlemail local part and hashes it with SHA-256. Only the hash reaches the component. The transport sets `sha256_email_address` in `user_data` immediately before the consented purchase and clears it afterwards.

## Public event

Observe events once on the document, including events from refreshed components. Register the listener before component initialization to see initial views.

```js
document.addEventListener('ViewsTheme:Analytics:Event', ({ detail }) => {
    const { name, parameters } = detail
    if (name === 'add_to_cart') {
        observeAddedItems(parameters.items)
    }
})
```

Each consented event that passes deduplication publishes a structured clone of allowed GA4 fields. The public payload excludes internal identifiers, user data, email hashes and DOM references. Products without a SKU can therefore lack a public `item_id`. Search terms that resemble email addresses or phone numbers are suppressed. Changing the copy has no effect on the Google payload. Avoid forwarding the same event back to the configured destination.
