# Architecture

ViewsTheme is a Shopware 6.7 platform plugin (`webflare/views-theme`) that acts as a storefront theme and ships storefront features (variants grid, preferred delivery date, search overlay, navigation drawer/bar, cart drawer, product listing/filters, reviews, address manager, …).

## Identity

| Property | Value |
|----------|-------|
| Technical name | `ViewsTheme` |
| Version | `3.0.0` (`composer.json`) |
| Composer package | `webflare/views-theme` |
| PHP namespace | `Webflare\ViewsTheme` |
| Plugin class | `Webflare\ViewsTheme\ViewsTheme` |
| UX component namespace | `ViewsTheme` |

## Directory layout

```
src/
  ViewsTheme.php
  Cms/                        # Custom CMS element resolvers (`shopware.cms.data_resolver`)
  Controller/
    Dev/                      # controllers loaded only when APP_ENV=dev
  Service/
  Struct/
  Subscriber/
  Twig/                       # ViIcon, ViUtilities (vi_define_cva / vi_class / vi_define_attrs / vi_attrs / vi_block / vi_merge_deep), ViCvaSlot, ViBlock*
  Resources/
    config/                   # services.xml always; routes_dev.xml via Bundle::configureRoutes and services_dev.xml via ViewsTheme::build() when APP_ENV=dev
    theme.json
    snippet/
    public/
    views/
      components/             # UX Twig (+ optional co-located Name.php class VMs)
      storefront/             # Existing page/layout overrides only
    app/administration/
      src/                    # Strict TypeScript only — minimal core CMS overrides (`sidebar`, `product-listing`, `product-description-reviews`, `buy-box`) + Settings → Extensions shortcut to native `sw.extension.config`
    app/meteor-app/           # Pure Meteor Admin SDK app (Vue 3 + strict TS + Meteor Component Library + shared admin snippets)
    app/storefront/
      src/                    # Theme SCSS/CSS + modules + legacy bundle entry
      dist/
```

## Layers

### Twig

- **UX components** under `views/components/` as `<twig:ViewsTheme:…>` — anonymous by default; optional co-located `Name.php` class components for view-model logic ([UX guide](conventions/ux-components.md#class-components-php-backed)).
- **Page overrides** only in existing `views/storefront/` files.
- **Thin bridges** (exception): new storefront files only when core has no theme override yet and a single include choke-point must mount UX — e.g. product card → [Product box](features/product-box.md), buy-widget → [Buy container](features/buy-container.md), product listing → [Product listing](features/product-listing.md), wishlist page / listing → [Wishlist](features/wishlist.md), pagination → [Pagination](features/pagination.md), sorting → [Sorting](features/sorting.md), breadcrumb → [Breadcrumb](features/breadcrumb.md), CMS product-description-reviews → [Product reviews](features/review.md) (`Cms:DescriptionReviews`), CMS image-gallery → [Gallery](features/gallery.md), CMS product-slider / cross-selling → [Carousel](features/carousel.md) (`Product:Carousel` / `Cms:CrossSelling`), CMS page / section / block templates → [CMS layout](features/cms.md), checkout cart page → [Cart page](features/cart-page.md), checkout finish page → [Checkout success](features/checkout-success.md), footer layout → [Footer](features/footer.md), cookie permission → [Cookie consent](features/cookie.md).
- **Dev showcase pages** (`APP_ENV=dev` only): `storefront/page/showcase/*.html.twig` mount existing `<twig:ViewsTheme:…>` tags in the page template. No showcase UX component. See [Component showcase](features/component-showcase.md).

### Administration (Pure Meteor App + minimal core CMS overrides)

- **Pure Meteor App (`src/Resources/app/meteor-app/`)** uses Vue 3 + strict TypeScript (`vue-tsc --noEmit`), `@shopware-ag/meteor-admin-sdk` and `@shopware-ag/meteor-component-library`. Registered as an npm workspace in the root `package.json` (single root `package-lock.json`), so `shopware-cli` and Shopware's `bin/build-administration.sh` automatically install and hoist its runtime dependencies into the plugin root `node_modules/`. Owns all admin snippets (`snippet/{en-GB,de-DE}.json`, auto-discovered by Shopware's `SnippetFinder`). Zero hybrid bridges and zero classic admin modules.
- **Shopping Experiences** uses `cms.registerCmsElement` in the Meteor App for `views-product-groups-tab`, `views-categories-overview`, [`views-slider`](features/slider.md), [`views-feature-items`](features/feature-items.md) and [`views-newsletter`](features/newsletter.md#newsletter-registration-block). `App.vue` maps each element's config, canvas and picker locations. `app/administration/src/cms/blocks.ts` registers matching single-slot blocks through `cmsService.registerCmsBlock` so each keeps its own name in Shopware 6.7.
- **Feature items** resolves an ordered collection of text and public images in `FeatureItemsCmsElementResolver`. `Cms:FeatureItems` filters empty entries and renders each [item](features/feature-items.md#component-api) inside `Grid`. `Cms:FeatureItems:Item` delegates images to `Media`. The admin picker and public image checks are shared with newsletter registration and the slider. `CmsMediaSubscriber` protects media referenced by all three elements across translated slot versions.
- **[Slider](features/slider.md)** uses `SliderCmsElementResolver` to batch viewport images and check link targets in the current sales channel. It generates SEO URLs and returns a `SliderStruct` containing ordered `SliderSlide` entries. `Cms:Slider` filters the entries before composing `Carousel` and `Cms:Slider:Slide`.
- **Newsletter registration** stores optional copy, a media ID and a fallback color. `NewsletterCmsElementResolver` resolves the decorative background and supplies a validated color through `NewsletterStruct`. `Cms:Newsletter` chooses the grid layout from the intro alone and mounts the shared `Newsletter:Form` on its own surface. The theme primary is the default when no image or valid color is available.
- **Core overrides & settings shortcut (`src/Resources/app/administration/src/`):** strict TypeScript only (`main.ts` + `extension/sw-cms/{sidebar,elements/product-listing,elements/product-description-reviews,elements/buy-box}`). `app/administration/src/main.ts` imports the `buy-box` extension and sets `viewsTheme.showProductHeader` to `true` by default. The overrides target core CMS components without SDK slots. The **Settings → Extensions → Views Theme** shortcut opens Shopware's native `sw.extension.config` (`config.xml`) screen.

### Storefront JS

- Co-located `<Name>.js` next to interactive UX components (`ShopwareComponent` + import map).
- Theme entry `app/storefront/src/main.js` is minimal (no PluginManager plugins remaining).
- Shared / domain JS modules live under `app/storefront/src/modules/` and are imported via `@views-theme/modules/…` (Vite alias) — see [javascript.md](conventions/javascript.md#module-layers).

### SCSS

- Theme styles: `app/storefront/src/scss/` via `theme.json`.

### Services (`src/Service/`)

| Service | Role |
|---------|------|
| `ProductListingGateway` | Category/search × results / catalog aggs / reduced aggs; unified `navigationId` |
| `FilterFacetPipeline` | Catalog resolve + optional availability (SSR Panel + batch options) |
| `FilterFacetResolver` | Aggregations → `FilterFacet[]` |
| `FilterAggregationLoader` | Catalog / reduced aggregation loads |
| `FilterRequestSelection` | Request param parse (`splitParam`, selected map) |
| `FilterAvailabilityApplier` | Pure facet mutation from reduced aggs |
| `FilterOptionsPayloadBuilder` | Batch JSON via pipeline + `ComponentHtmlRenderer` |
| `FilterComponents` | Const map of UX filter component names (not DI) |
| `ComponentData` | Static helpers for reading form and page data |
| `ThemeCssVariables` | Resolves `custom.css` fields for the active theme and sales channel |
| `ComponentHtmlRenderer` | UX `createAndRender` + media/SEO placeholders (SoT) |
| `SalesChannelContextAccessor` | Request-stack SCC for class components |
| `ProductReviewGateway` | Review load for XHR / CMS |
| `ReviewPointsNormalizer` | Normalize `points` query shapes |
| `VariantsLoader` | Variants grid DAL reads: filtered count / page, option groups of all visible variants |
| `VariantsGridLoader` | Variants grid state from the request (page, option filter) for the PDP extension and the load XHR |
| `ProductDetailUrlBuilder` | Listing / PDP product URLs |
| `BuyBoxHeaderResolver` | Reads the CMS slot header setting for buy-box variant switches |
| `ProductPriceResolver` | Price view-model DTO |
| `ShippingMethodPriceResolver` | Confirm shipping quotes: cart delivery total when present, otherwise `DeliveryCalculator` on a scratch cart |
| `ThemeParametersResolver` | Resolve active `theme.json` → Twig `themeParameters` (icons, etc.; not CSS assignment) |
| `FooterCmsUrlResolver` | Footer contact / revocation / shipping CMS URLs from service menu or nav `seoUrl` |

### Structs (`src/Struct/`)

| Struct | Role |
|--------|------|
| `OrderHistoryPeriod` | Validates the order history period and calculates its start date |
| `ListingScope` | Category vs search listing scope |
| `FilterFacet` | Facet DTO for filters |
| `ConfiguratorOptionFace` | Option label kind (`text`, `color`, `media`) plus name, hex, and media |
| `ProductPriceData` | Price view-model |
| `VariantsGrid` | Variants grid payload (`page.extensions.viewsTheme.variantsGrid`): rows, option groups, pagination, selected option ids |
| `VariantsGridPagination` | Variants grid pagination state |
| `CookieGroupView` / `CookieEntryView` | Cookie manager group / switch view-models |

## Subscribers

| Subscriber | Event / role |
|------------|----------------|
| [`AccountOrderPageSubscriber`](../src/Subscriber/AccountOrderPageSubscriber.php) | `OrderRouteRequestEvent` filters orders by status and period. `AccountOrderPageLoadedEvent` exposes the [account filters](features/account.md) |
| `BuyBoxVariantSwitchSubscriber` | `SwitchBuyBoxVariantEvent` → `product.extensions.viewsTheme.showHeader` |
| `ProductPageSubscriber` | `ProductPageLoadedEvent` → `page.extensions.viewsTheme.variantsGrid` |
| `CheckoutConfirmPageSubscriber` | `CheckoutConfirmPageLoadedEvent` → `deliveryDate` and `shippingPrices` extensions |
| `CheckoutFinishPageSubscriber` | `CheckoutFinishPageOrderCriteriaEvent` → payment/shipping method `media` + `orderCustomer` |
| `CheckoutOrderPlacedSubscriber` | `CheckoutOrderPlacedEvent` → persist preferred delivery date |
| `CartContextSubscriber` | `StorefrontRenderEvent` → cart on SCC / `window.cartCount` |
| `ThemeConfigSubscriber` | `StorefrontRenderEvent` → Twig `themeParameters` |
| `ReviewRequestSubscriber` | `KernelEvents::REQUEST` → normalize review `points` query |

Child themes and plugins can also subscribe to Symfony UX Twig Component lifecycle events. See [Extending — Twig component events](extending.md#twig-component-events).

## Page extensions

| Key | Subscriber | Purpose |
|-----|------------|---------|
| `orderFilter` | `AccountOrderPageSubscriber` | Available states and validated status and period for order history |
| `variantsGrid` | `ProductPageSubscriber` | Variants grid payload on PDP |
| `deliveryDate` | `CheckoutConfirmPageSubscriber` | Preferred delivery date field config |
| `shippingPrices` | `CheckoutConfirmPageSubscriber` | Method id → shipping total for confirm selection rows |

## Storefront routes

ViewsTheme storefront controllers use a dedicated URL path prefix:

| Rule | Detail |
|------|--------|
| Path prefix | **`/vi/…`** |
| Route names | Prefer `frontend.views-theme.*` (feature-specific names OK when already established) |
| Generation | Always `path('route.name')` in Twig — never hardcode paths in JS |
| Avoid | New `/widgets/…` paths (core-style; collision-prone) |

Examples:

| Name | Path |
|------|------|
| `frontend.views-theme.search.suggest` | `/vi/search/suggest` |
| `frontend.views-theme.navigation.drawer` | `/vi/navigation/drawer` |
| `frontend.views-theme.navigation.drawer.menu` | `/vi/navigation/drawer/menu` |
| `frontend.views-theme.navigation.flyout` | `/vi/navigation/flyout/{navigationId}` |
| `frontend.views-theme.cart.drawer` | `/vi/cart/drawer` |
| `frontend.views-theme.cart.page` | `/vi/cart/page` |
| `frontend.views-theme.listing.category` | `/vi/listing/category/{navigationId}` |
| `frontend.views-theme.listing.category.aggregations` | `/vi/listing/category/{navigationId}/aggregations` |
| `frontend.views-theme.listing.category.filter-options` | `/vi/listing/category/{navigationId}/filter-options` |
| `frontend.views-theme.listing.search` | `/vi/listing/search` |
| `frontend.views-theme.listing.search.aggregations` | `/vi/listing/search/aggregations` |
| `frontend.views-theme.listing.search.filter-options` | `/vi/listing/search/filter-options` |
| `frontend.views-theme.filter.drawer.category` | `/vi/filter/drawer/category/{navigationId}` |
| `frontend.views-theme.filter.drawer.search` | `/vi/filter/drawer/search` |
| `frontend.views-theme.review.list` | `/vi/product/{productId}/reviews` (GET) |
| `frontend.views-theme.review.save` | `/vi/product/{productId}/reviews` (POST) |
| `frontend.views-theme.gallery.fullscreen` | `/vi/gallery/fullscreen` |
| `frontend.views-theme.cookie.manager` | `/vi/cookie/manager` |
| `frontend.views-theme.cookie.consent` | `/vi/cookie/consent` |
| `frontend.views-theme.address.manager` | `/vi/address/manager` |
| `frontend.views-theme.address.editor` | `/vi/address/editor` (GET) |
| `frontend.views-theme.address.editor.save` | `/vi/address/editor` (POST) |
| `frontend.views-theme.address.switch` | `/vi/address/switch` |
| `frontend.views-theme.components.forms` | `/vi/components/forms` (`APP_ENV=dev` only) |

`routes.xml` excludes `Controller/Dev/`. `routes_dev.xml` imports that directory and is loaded only when the kernel environment is `dev`. `ViewsTheme::build()` loads `services_dev.xml` in that same environment, so the controller service is absent otherwise.

Legacy feature routes (e.g. variants grid under `/checkout/variants-grid/…`) may predate this convention; new routes must use `/vi/…`.

### HTTP cache (`_httpCache`)

Shopware only HTTP-caches a route that opts in with `PlatformRequest::ATTRIBUTE_HTTP_CACHE => true` in its route `defaults`. Without it, `CacheResponseSubscriber` marks the response `no-cache`, and every request runs the full context, loader and render.

| Rule | Detail |
|------|--------|
| Opt in | `GET` routes whose output depends only on the URL (path + query) and the context hash (language, currency, customer group, logged-in state, …) |
| Opt out | Cart or customer state (cart, address, the customer's own review), free-text search terms (unbounded keys, low hit rate; core `/suggest` is not cached either), `POST` |
| Invalidation | Cache tags come from the core routes the controller loads through (`NavigationRoute`, `ProductListingRoute`, `MediaRoute`, …). Load data through those routes or loaders, not through raw repositories, or the cached response will not be invalidated |
| New route | Decide on `_httpCache` explicitly and add the route to the table below |

| Cached | Not cached (reason) |
|--------|---------------------|
| `navigation.drawer`, `navigation.drawer.menu` (core `frontend.menu.offcanvas` parity) | `cart.drawer`, `cart.page`, `checkout.variants-grid.*` (cart) |
| `navigation.flyout` | `address.*` (customer) |
| `gallery.fullscreen` | `review.list` (`Review:Form` reads the customer's own review) |
| `listing.category`, `listing.category.aggregations`, `listing.category.filter-options` (core CMS navigation page parity) | `search.suggest`, `listing.search*`, `filter.drawer.search` (search term) |
| `filter.drawer.category` | `cookie.manager`, `cookie.consent` (rarely hit; core cookie offcanvas is not cached either) |
| — | `components.forms` (`/vi/components/forms`, development showcase only) |

Route names above omit the `frontend.views-theme.` prefix.

The server-side HTTP cache is separate from the client-side rule in [lazy-loaded shells](conventions/javascript.md#lazy-loaded-shells-critical). Shells still refetch on every open; with `_httpCache` that refetch is a cache hit.

## UX XHR component responses (critical)

XHR controllers that render UX components via `ComponentRendererInterface` **must** run the same SEO/media placeholder replacement as core `StorefrontController::renderStorefront()`.

| Rule | Detail |
|------|--------|
| Response | `AbstractComponentController::renderComponent()` sets `X-Robots-Tag: noindex` and `Content-Type: text/html; charset=UTF-8` |
| Request | `ComponentHtmlRenderer` leaves HTML unchanged without a current request. Otherwise it replaces media first, then SEO when the request has a sales channel context and a non-empty storefront URL. |
| Never | `new Response($this->components->createAndRender(…))` without replace |
| Why | `category_url()` / `seoUrl()` emit placeholders (`{domain}/navigation/{id}#`); unresolved → 404 |
| Replace | `MediaUrlPlaceholderHandler` then `SeoUrlPlaceholderHandler` (host = `RequestTransformer::STOREFRONT_URL`) |
| JSON HTML | Filter options and the rows and pagination returned by `VariantsGridController` go through `ComponentHtmlRenderer::render()` |

Controllers: `CartDrawerController`, `CartPageController`, `NavigationFlyoutController`, `NavigationDrawerController`, `SearchOverlayController`, `GalleryFullscreenController`, `FilterDrawerController`, `ListingController`, `ReviewController`, `AddressManagerController`, `CookieController`.

## Theme XHR controllers (data, App hooks)

Controllers orchestrate core data into ViewsTheme UX components. They do not reimplement cart/nav/search domain logic.

| Step | Required |
|------|----------|
| 1 | Load via core loader / service (prefer interfaces) |
| 2 | Fire the matching App `*LoadedHook` when core defines one for that DTO |
| 3 | Map DTO → component props (thin) |
| 4 | `renderComponent()` only — never raw `createAndRender` |

| Theme route / controller | Loader | App hook | Notes |
|--------------------------|--------|----------|--------|
| Cart drawer (`CartDrawerController`) | `CheckoutCartPageLoader` | `checkout-cart-page-loaded` (`CheckoutCartPageLoadedHook`) | **Cart page DTO**, not offcanvas widget. Loader also dispatches `CheckoutCartPageLoadedEvent`. |
| Cart page XHR (`CartPageController`) | `CheckoutCartPageLoader` | `checkout-cart-page-loaded` (`CheckoutCartPageLoadedHook`) | HTML `Cart:Page` islands; [cart-page.md](features/cart-page.md) |
| Listing results/aggs (`ListingController`) | `ProductListingGateway` → core listing/search routes | *(none on raw listing DTO)* | Results use `no-aggregations`; reduced aggs / filter-options via gateway; [product-listing.md](features/product-listing.md) |
| Filter drawer (`FilterDrawerController`) | `ProductListingGateway` catalog aggs | *(none on raw listing DTO)* | HTML `Filter:Drawer`; [filters.md](features/filters.md) |
| Nav drawer open (`NavigationDrawerController::drawer`) | `MenuOffcanvasPageletLoader` | `menu-offcanvas-pagelet-loaded` | Same offcanvas menu data as core |
| Nav drawer langs/currencies (same action) | `HeaderPageletLoader` | `header-pagelet-loaded` | Header chrome only on full drawer open |
| Nav drawer menu drill (`::menu`) | `MenuOffcanvasPageletLoader` | `menu-offcanvas-pagelet-loaded` | No header load |
| Search suggest (`SearchOverlayController`) | `SuggestPageLoader` | `suggest-page-loaded` | |
| Nav flyout (`NavigationFlyoutController`) | `NavigationLoaderInterface` | *(none — no core pagelet hook)* | Tree API + theme depth math |
| Reviews list/save (`ReviewController`) | `ProductReviewGateway` → `AbstractProductReviewLoader`; save → `AbstractProductReviewSaveRoute` | `product-reviews-widget-loaded` | HTML `Review:Results` / `Review:Panel`; [review.md](features/review.md) |
| Gallery fullscreen (`GalleryFullscreenController`) | `AbstractMediaRoute` / `MediaRoute` | *(none — raw media list)* | HTML `Gallery:Fullscreen`; [gallery.md](features/gallery.md) |
| Address manager (`AddressManagerController`) | `AddressListingPageLoader` | `address-book-widget-loaded` (`AddressBookWidgetLoadedHook`) | HTML `Address:Manager` / editor View island; upsert + context switch; [address-manager.md](features/address-manager.md) |
| Cookie manager (`CookieController::manager`) | `AbstractCookieRoute` / `CookieRoute` (service id, decorators apply) | *(none — core cookie offcanvas has no page hook)* | HTML `Cookie:Manager`; consent request has no loader; [cookie.md](features/cookie.md) |

**Not used for cart drawer:** `OffcanvasCartPageLoader` / `checkout-offcanvas-widget-loaded`. Theme cart UX needs the full cart page shape (summary, shipping calculation, line items). Third parties enriching cart drawer data should use cart-page hooks/events, not offcanvas-widget ones.

## Related

- [Configuration](configuration.md)
- [UX components](conventions/ux-components.md)
- [Variants grid](features/variants-grid.md)
- [Preferred delivery date](features/delivery-date.md)
- [Search overlay](features/search-overlay.md)
- [Navigation drawer](features/navigation-drawer.md)
- [Navigation bar](features/navigation-bar.md)
- [Cart drawer](features/cart-drawer.md)
- [Cart page](features/cart-page.md)
- [Checkout confirm](features/checkout-confirm.md)
- [Footer](features/footer.md)
- [Address manager](features/address-manager.md)
- [Filters](features/filters.md)
