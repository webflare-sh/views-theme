# Upgrade to ViewsTheme 3.0

ViewsTheme 3.0 requires Shopware 6.7.16 or later in the 6.7 series. Check your shop settings even if you use the theme without modifications. If you maintain a child theme or plugin, compare its overrides before deploying.

This guide covers **2.2.2 to 3.0.0**. From an earlier 2.x release, also review the intervening entries in the [changelog](CHANGELOG.md).

## What changed

| Area | 2.2.2 | 3.0 |
|---|---|---|
| Core and Storefront | `^6.7.14` | `~6.7.16` |
| Registration | Three personal fields under billing | Top-level fields |
| Addresses | Fixed fields | Country-specific lines |
| Reorder | Posted line items | Order ID in the route |
| CMS | Core templates for many elements | Theme components behind Storefront bridges |
| Buy forms | Bubble-phase submit handling | Theme cart owner and consented events based on confirmed cart changes |
| Shop defaults | No footer signup or buy-box SKU, fullscreen always on | Signup and SKU on, fullscreen follows each gallery |

## What stays the same

The package `webflare/views-theme`, plugin class `Webflare\ViewsTheme\ViewsTheme`, PHP namespace, PSR-4 mapping and `@ViewsTheme` remain unchanged. There is no new explicit PHP constraint. `twig/html-extra` stays at `^3.12`.

There are no PHP class removals or renames, database migrations or removed theme Twig functions, filters or tags in this update. `services.xml` registers three new services, `BuyBoxHeaderResolver`, `BuyBoxVariantSwitchSubscriber` and `AnalyticsExtension`. Existing service IDs remain unchanged. Do not repeat the 1.x plugin-row SQL migration.

## Upgrade steps

### 1. Check Shopware and Composer requirements

Resolve both `shopware/core` and `shopware/storefront` at `~6.7.16` before or alongside the theme update. The GARAN label needs the corresponding route and Twig filters. Check PHP compatibility with the resolved packages.

### 2. Audit the child theme before updating

Save the current code, dependency lock, assets, channel settings and CMS layouts. Record theme inheritance, decorated services and screenshots at 375px and 1280px or wider. Compare every override with both parent versions, including copied templates that omit new blocks.

Paths starting with `storefront/` or `components/` are relative to `src/Resources/views/`. Component names omit the `ViewsTheme:` prefix in prose.

### 3. Update ViewsTheme and its PHP dependencies

Change the dependency wherever the shop or child pins the parent. Update the lock using your normal deployment workflow.

**Before**

```json
{ "require": { "webflare/views-theme": "^2.0" } }
```

**After**

```json
{ "require": { "webflare/views-theme": "^3.0" } }
```

#### BuyContainer and variant switches (#222)

Keep the two constructor arguments `SalesChannelContextAccessor` and `SystemConfigService`. If you adopted the pre-release third argument, remove `cms_slot.repository` from component overrides, factories and tests. Only `BuyBoxHeaderResolver` needs it.

`BuyContainer::$showHeader` is a boolean that defaults to `true`. Direct mounts should pass a boolean or omit the prop. On variant switches, `BuyBoxVariantSwitchSubscriber` stores the resolver result in `product.extensions.viewsTheme.showHeader`. Custom buy-widget bridges should prefer an explicit non-null `showHeader`, then the extension, then `true`.

#### Shopware APIs scheduled for removal in 6.8 (#222)

Check custom overrides against these replacements, available with the existing Shopware requirement.

- Read search results through `getEntities()->first()` or `getEntities()->getElements()`. Use `searchResult.entities` in Twig.
- Use `hasLineItemWithProductType(ProductDefinition::TYPE_PHYSICAL)` for shipping. Set `LineItem::PAYLOAD_PRODUCT_TYPE` in cart fixtures.
- Add `NavigationRoute::ALL_TAG` once for configured categories.
- Type product stream dependencies as `AbstractProductStreamBuilder` and call `enrichCriteria($criteria, $streamId, $context)`.

#### Nullable properties and price data

Match redeclared properties to `Pagination::$ownerComponent` (`string` → `?string`). Check callers that assume a value is always present.

`src/Struct/ProductPriceData.php` appends `?float $listPricePercentage = null`, `?float $regulationPricePercentage = null` and `bool $displaySalePrice = false`. Old positional calls still work. Update custom resolvers and serializers to match `src/Service/ProductPriceResolver.php` for the new savings and sale styling.

#### Custom controllers and form helpers

- If you construct `VariantsGridController` directly, pass `ComponentHtmlRenderer` as its fourth argument. Remove custom `rowsTemplate` and `paginationTemplate` query values. Override the [grid components](docs/features/variants-grid.md#custom-controller) through Twig UX events for both initial and paginated renders.
- `ComponentData::field()` adds a final `mixed $formViolations = null` after `$autocomplete`. Pass violations through wrappers. Use `inputData()` and `resolveViolationPath()` in `src/Service/ComponentData.php` to match submitted values and available prefixed or unprefixed errors.
- Return the cart and its errors in custom cart page and drawer fragments. Analytics settings come from the page head. Forward `fallbackTitle` in fullscreen requests as in `GalleryFullscreenController`.
- Check copied view models for registration `personalData`, line-item `currency`, order `reorderable`, footer revocation state, card `sku`, manufacturer and delivery visibility, configurator `pageType` and `buyBoxElementId`, and rating `reviewsTabId`.

### 4. Update Twig overrides and component contracts

#### Breaking changes in 3.0.0 — removed component props (#219)

Remove these unused props from component tags and from parent defaults or spreads. Symfony UX treats undeclared inputs as HTML attributes, so stale keys can appear on the child’s root element.

| Component | Remove | Keep on the parent |
|---|---|---|
| `Address:Manager:View` | `redirectTo`, `switchUrl` | `Address:Manager` uses both for address switching |
| `LineItem:Header` | `nestingLevel` | `LineItem:Product` uses the level for nested rows |
| `Navigation:Drawer:Item` | `menuUrl` | `Navigation:Drawer:Menu` passes the URL to its header |
| `Review:Login` | `parentId` | `Review:Form` submits the parent ID |

#### Block overrides and nested slots

In copies of `Product:Listing:Results`, expose the empty state to callers. Keep the matching closing tag.

**Before**

```twig
{% block empty %}{{ message }}{% endblock %}
```

**After**

```twig
{% vi_block empty %}{{ message }}{% endvi_block %}
```

A caller can now provide its own content as `Wishlist:Listing` does.

```twig
<twig:ViewsTheme:Product:Listing:Results :searchResult="searchResult">
    <twig:block name="empty">{{ message }}</twig:block>
</twig:ViewsTheme:Product:Listing:Results>
```

#### Address formatting and address manager

`Address:Format` uses the translated country format, then the raw country format, then the core default. The default omits salutation, title, state and phone. The country determines which fields share a line.

`root` remains. Replace the old CVA slots and nests `title`, `fullName`, `company`, `department`, `street`, `additionalLine1`, `additionalLine2`, `zipcode`, `city`, `countryState`, `country` and `phone` with `format`. Style the whole format with `format:class` or individual lines as below.

**Before**

```twig
<twig:ViewsTheme:Address :address="address" street:class="text-muted" fullName:class="fw-semibold" />
```

**After**

```twig
<twig:ViewsTheme:Address
    :address="address"
    format:line:class="text-muted"
    :format:cva="{ line: { variants: { first: { true: 'fw-semibold text-body' } } } }"
/>
```

First-line emphasis only approximates the old name styling. The combined `fullName` block is gone. Other field blocks now forward segment data through `vi_block`. The `salutation`, `firstName` and `lastName` blocks are new.

`Address:Manager:Item` and `Address:Manager:Item:Hero` put the address in `label` and leave `description` empty. Move summary selectors there and check Hero styling for `name`, `lines` and `line`.

#### Registration, profile and address forms

Update account, checkout and customer group request readers, validation paths and serializers.

**Before**

```php
$salutationId = $data['billingAddress']['salutationId'];
$accountType = $data['billingAddress']['accountType'];
$title = $data['billingAddress']['title'];
```

**After**

```php
$salutationId = $data['salutationId'];
$accountType = $data['accountType'];
$title = $data['title'];
```

`Account:Form:Personal` defaults `prefixPersonalFields` to true. Registration passes false for billing personal details. Keep shipping prefixes and the prefixes of actual address fields.

- **Rehydration after validation errors.** `personalData` merges billing data with top-level personal, VAT and birthday values. Address editing retains submitted input and the original address ID. Violation-path fallback distinguishes prefixed and unprefixed inputs, with special handling for shipping.
- **Customer group registration.** Forward `errorRoute` and `errorParameters`. The previous `false` title fallback becomes `null`. Preserve requested customer-group identity on failures.
- **Company and VAT fields.** Review `showOptionalCompany=false`, `companyRequired=true`, `showDepartment=true`, `vatRequired=false`, `prefixedName=true` and `showVat=false` on `Address:Editor`. Profile explicitly suppresses department and determines VAT requirements from the billing country. Address-book and separate shipping forms can offer optional company fields.
- **Conditional `company` block semantics.** In `Address:Input:AccountType`, the standalone company branch changes from `vi_block company` to ordinary `block company`. The company block inside `Form:Toggle` remains `vi_block`. Audit both branches. A global replacement would break the toggle branch.
- **Country validation.** State visibility accounts for displayed **or required** states. Saved state selection survives initialization. ZIP and VAT patterns are applied and revalidated using the new country-option data attributes. Preserve `data-zipcode-pattern`, `data-check-zipcode-pattern`, `data-vat-id-pattern` and `data-check-vat-id-pattern`.
- **Guest and profile visibility.** Guests receive account conversion and session-close actions. Credentials, changes and delete sections are conditional. Salutations and company eligibility follow core behavior. Existing blocks remain but may no longer render for guests.

#### Pagination and wishlist

Direct `Pagination:Item` mounts now default to `ownerComponent=null` for native navigation. Account history explicitly uses null. The parent `Pagination` keeps its listing default. For direct AJAX listing items, make the owner explicit.

**Before**

```twig
<twig:ViewsTheme:Pagination:Item :page="2" href="?p=2" />
```

**After**

```twig
<twig:ViewsTheme:Pagination:Item :page="2" href="?p=2" ownerComponent="ViewsTheme:Product:Listing" />
```

- **Wishlist root.** `.vi-wishlist[hidden]` → `.vi-wishlist.d-contents`. Remove selectors and scripts assuming the owner is always hidden.
- **Guest wishlist lifecycle.** Guest products load through `frontend.wishlist.guestPage.pagelet`, newest first, at most 100. In `Wishlist/Listing.html.twig`, pass the exact `searchResult.total` as `data-wishlist-total` on `Product:Listing:Results` for guest pagelets. Each card needs a unique requested ID in `data-product-information`. For zero results, keep `data-wishlist-total="0"` and an empty state with `role="status"`. The loader prunes missing IDs only after validating the response.
- **Account wishlist and minimal header.** Logged-in pagination receives a results URL. Minimal headers can mount the wishlist owner. Manufacturer and delivery blocks appear on wishlist cards. Empty illustration changes from `bundles/viewstheme/illustrations/wishlist-empty.svg` to `assets/illustration/wishlist_empty.svg` in the theme asset package.

#### Cart, checkout and order history

In `Order:Reorder`, change the form action and remove the `items` block with its hidden `lineItems[…]` fields. Keep these fields on ordinary product buy forms. Hide reorder if no ordered product is available for reorder in the channel.

**Before**

```twig
action: path('frontend.checkout.line-item.add')
```

**After**

```twig
action: path('frontend.checkout.cart.reorder', { orderId: order.id })
```

- **Independent line-item actions.** Previously quantity and removal were coupled. v3 evaluates `showQuantitySelect`, `showRemoveButton`, `stackable`, `removable` and nesting separately. The `quantityInput` and `remove` blocks remain, with an additional `quantity` fallback. Digital products allow quantity adjustment when `maxPurchase > 1`.
- **Promotion removal.** Removable promotions now have removal controls. The price moves inside a new `footer` block. Additional props include `showRemoveButton`, `nestingLevel`, redirects and `currency`.
- **Nested products and downloads.** Nested products render in an accordion, order downloads render for granted files, and nested items use `data-nested`. New `children` and `downloads` blocks affect custom grids and full-template copies.
- **Currency and feature formatting.** Order currency is propagated through the component tree. Features now use typed attributes, properties, custom-field formatting, units, dates and reference prices. `hasReferencePrice`, `currency`, and `label`/`value` feature nests are relevant to overrides.
- **Cart page CVA and DOM ownership.** The `empty` layout variant and grid sizing move from `items` to `main`. The `items` block and nest still exist inside `main`. Preserve `[data-cart-page-main]`, `add_product`, `addProduct` and the separate aside.
- **Cart errors and drawer behavior.** AJAX refreshes surface cart errors and warnings. Gross/net tax text reads `cart.price.taxStatus`. `openOnActions` changes from unconditional `['add']` to a value derived from `core.cart.openOffcanvasAfterAddToCart`.
- **Add by product number.** New `checkoutAddProductByNumberFormActive`, default `false`. The form posts `number` to `frontend.checkout.product.add-by-number` and mounts `Cart:AddProductForm`.
- **Checkout comment persistence.** `localStorage` → `sessionStorage`. Legacy data is cleared, and the matching confirm-form submit clears the current comment. Preserve `formId` and the form association.
- **Payment editing.** The selected and submitted payment method changes from `context.paymentMethod.id` to `page.selectedPaymentMethodId`. New `flashes` block for session messages.
- **Order details and documents.** All delivery tracking codes render, with HTTP(S)-only links. Comment and tracking share the new `info` wrapper. `value` becomes optional on `Order:SummaryItem` and `content` becomes overridable. Documents sort newest first, support DocumentV2 media and document formats, and preserve the legacy filename suffix.

#### Product pricing, cards and buy boxes

`Product:Action:BuyParameter` no longer includes the `meta` block or the hidden `product-name` input. Remove overrides of that block and scripts reading the field. Keep the redirect and line-item fields, including the hidden minimum quantity when `showQuantity` is false. Use [theme analytics events](docs/features/analytics.md#public-event) for tracking.

`Product:Price` keeps the `listPrice` wrapper and block. Move strike-through styling to the numeric value so it does not affect the saving or accessible labels.

**Before**

```twig
:cva="{ listPrice: { base: 'text-decoration-line-through' } }"
```

**After**

```twig
:cva="{ listPriceValue: { base: 'text-decoration-line-through' } }"
```

Regulation price takes precedence for savings and discount badges. From-prices suppress struck list prices. Check `label`, `listPriceLabel`, `percentage` and `averagePercentage`. The `unit` variant `hasListPrice` now receives `displaySalePrice`. Tiered rows have their own `regulation` slot.

- **Price affixes and reference prices.** Reference price markup now delegates to `Product:PurchaseUnit`. Tiered pricing supports list price, saving and regulation price per row. Honor `core.listing.beforeListPriceSnippetKey` and `core.listing.afterListPriceSnippetKey`, including applicable legacy snippet fallbacks.
- **Product card tax note.** `priceShowTaxNote=false` → `null`, resolving from `core.listing.allowBuyInListing`. Pass explicit `false` to preserve the old appearance.
- **Product header and SKU.** `Cms:BuyBox` passes the CMS setting `viewsTheme.value.showProductHeader` as `showHeader`, defaulting to `true`. New plugin setting `productDetailProductNumberActive=true`. Preserve the distinction between hiding the entire header and hiding the SKU.
- **Unavailable-product template and removed snippet.** The generic unavailable alert disappears. A restock alert remains only for non-closeout products below minimum purchase quantity with delivery and restock times. Remove references to **`viewsTheme.product.unavailable`**. The `alert` block still exists inside the conditional.
- **GARAN rendering.** Eligible products gain an inline disclosure. Line items use an asynchronously loaded modal via `frontend.product.garan-label`. Preserve guarantee data, manufacturer/model information, `garanLabel` payload support, and core `sw_garan_label_duration`, `sw_garan_label_nested`, `sw_garan_label_link` usages. Check both `Product:BuyContainer` and `LineItem:Product` for `Product:GaranLabel`.

#### Gallery, videos and icons

- **Gallery fallback and video.** A placeholder appears for missing or unsupported-only media. Spatial media remain unsupported. `fallbackTitle` propagates through fullscreen requests. Core `utilities/video.html.twig` overrides no longer affect these videos. Preserve `.vi-media-video`.
- **Icon macro and selectors.** Remove imports of the deleted `components/icon/icon.html.twig` template. Replace `{% sw_icon 'check' %}` with `{{ vi_icon('check') }}` for ViewsTheme or `{% sw_icon 'checkmark' %}` for Shopware core. `_icon.scss` limits theme styles to `span.icon:empty` (CSS mode) and `svg.icon` (SVG mode). Core icons (`span.icon > svg`) keep their styles. Missing core names such as `check` leave whitespace in the span, so it never matches `span.icon:empty` or appears as a filled square without `--svg`. Audit `.icon`, `--icon-size`, `--icon-color` and `--svg`.

### 5. Move Storefront overrides to theme components

#### Core CMS element bridges

These fourteen new standalone bridges under `storefront/element/cms-element-{type}.html.twig` mount components under `components/Cms/`.

- `text` → `Cms:Text`
- `html` → `Cms:Html`
- `category-name` → `Cms:CategoryName`
- `category-navigation` → `Cms:CategoryNavigation`
- `product-name` → `Cms:ProductName`
- `image` → `Cms:Image`
- `manufacturer-logo` → `Cms:ManufacturerLogo`
- `video` → `Cms:Video`
- `image-slider` → `Cms:ImageSlider`
- `youtube-video` → `Cms:YouTubeVideo`
- `vimeo-video` → `Cms:VimeoVideo`
- `product-box` → `Cms:ProductBox`
- `product-listing` → `Cms:ProductListing`
- `wishlist-listing` → `Cms:WishlistListing`

Five existing bridges dropped `sw_extends`. Child overrides can still use the following outer blocks. Calls to `parent()` there now reach theme output instead of the original inner core blocks.

- `cms-element-cross-selling.html.twig` → `cms_element_cross_selling_tabs_inner`
- `cms-element-image-gallery.html.twig` → `element_image_gallery`
- `cms-element-product-description-reviews.html.twig` → `element_product_description_reviews`
- `cms-element-product-slider.html.twig` → `element_product_slider`
- `cms-element-sidebar-filter.html.twig` → `element_sidebar_filter`

Product slider also retains `element_product_slider_skip_slider`, `element_product_slider_carousel` and `element_product_slider_target_after_slider`.

Treat `form` and `buy-box` as separate new bridges. Keep `cmsPage`, `page`, `section`, `landingPage`, listing and form context through `Cms:Block` and `Cms:Element`. Distinct plugin and app elements retain the Storefront include fallback.

For example, move an image class from a core inner block to the `image` CVA slot. This child bridge keeps the responsive thumbnail and decorative-image logic.

```twig
{% sw_extends '@Storefront/storefront/element/cms-element-image.html.twig' %}

{% block element_image %}
    <twig:ViewsTheme:Cms:Image :element="element" :cva="{ image: { base: 'cms-image rounded' } }" />
{% endblock %}
```

Review `Cms:Aligned`, `Cms:MediaFrame` and `Cms:EmbeddedVideo` for shared changes. Check mapped and static headings, active category expansion, folder labels, media and manufacturer fallbacks, video covers and autoplay. Move image slider overrides to `Cms:ImageSlider` and its `carousel:*` and `item:*` nests. Use `Carousel` with `:slides="1" gap="none"`, `controlPlacement` and `dots` for custom image sliders. [Slide sizing](docs/features/carousel.md#slide-sizing) defaults to `auto` and accepts a positive integer or a map such as `:slides="{ base: 1, md: 2, lg: 3 }"`. Keep the theme breakpoint rules in `layout_head_theme_css_vars`. Remove legacy slider initialization and generated navigation selectors. Keep `data-cms-video-element` and `data-cms-gdpr-video-element`. Test provider cookies and `CookieConfiguration_Update` for gated embeds.

In `Cms:Section`, pass the media entity. Replace inline background image and size selectors with `img.cms-section-background.media-mode--{mode}`. The `background` block uses `sw_thumbnails`. Background color remains independent.

**Before**

```twig
:backgroundImage="section.backgroundMedia|sw_encode_media_url"
```

**After**

```twig
:backgroundMedia="section.backgroundMedia"
```

#### CMS forms

`storefront/element/cms-element-form.html.twig` mounts `Cms:Form` only for these three types. Handle additional types explicitly in the bridge. The shell exposes `vi_block fields` and the `form`, `captcha`, `privacy` and `submit` nests.

| Type and field component | Route | Payload |
|---|---|---|
| `contact` · `Cms:Form:Contact` | `frontend.form.contact.send` | Personal fields, email, phone, subject, comment and slot context |
| `newsletter` · `Cms:Form:Newsletter` | `frontend.form.newsletter.register.handle` | `option`, email and optional personal fields without slot context |
| `revocationRequest` · `Cms:Form:RevocationRequest` | `frontend.form.revocation.request` | Email, required `contractNumber`, optional comment and slot context |

Preserve `slotId`, `navigationId` and `entityName` where supplied. Keep unique form and captcha IDs. Unsubscribe hides and disables the personal fieldset and changes the button label. Successful CMS responses replace only that form, mixed responses preserve input and an empty array reloads the page.

For example, in a contact-only mount, move a custom field layout to the `fields` slot. Pass the same ID to both components. Keep the original bridge for other types.

```twig
{% set contactId = 'vi-cms-form-' ~ element.id %}
<twig:ViewsTheme:Cms:Form :element="element" :formId="contactId" :page="page" :data="data" :formViolations="formViolations">
    <twig:block name="fields">
        <twig:ViewsTheme:Cms:Form:Contact
            :element="element" :formId="contactId" :data="data" :formViolations="formViolations"
            :cva="{ details: { base: 'd-flex flex-column gap-4' } }"
        />
    </twig:block>
</twig:ViewsTheme:Cms:Form>
```

#### Product and wishlist listings

Both `storefront/component/product/listing.html.twig` and `storefront/component/wishlist/listing.html.twig` **keep** `sw_extends`. Category and search URL selection moves to `Cms:ProductListing`. Forward `searchResult`, `dataUrl`, `filterUrl`, `params`, `sidebar`, `boxLayout`, `displayMode`, `ariaLiveUpdates` and `disableEmptyFilter` where applicable. Keep the wishlist results URL for signed-in pagination.

#### Delivery information and media

Move wishlist card changes from `storefront/component/wishlist/delivery-information.html.twig` to `Wishlist:DeliveryInformation`. Move product video changes from `storefront/utilities/video.html.twig` to `Media:Video` for `Gallery:Slide` and `Product:Cover`.

For example, move a buy-box delivery line style to the component mount.

**Before**

```twig
{% sw_include '@Storefront/storefront/component/delivery-information.html.twig' %}
```

**After**

```twig
<twig:ViewsTheme:Product:DeliveryInformation :product="product" line:class="text-muted" />
```

#### Captcha and form violations

`Captcha:Legacy` no longer includes `storefront/component/captcha/{type}.html.twig`. Only `honeypot`, `basicCaptcha`, `googleReCaptchaV2` and `googleReCaptchaV3` have built-in mappings. Other types render nothing. `Captcha::entry()` is private.

For a custom type, adapt the [child subscriber](docs/extending.md#swap-the-component-that-renders). Inject a trusted map of plugin type names to registered child component names as `$this->componentsByType`. Use this handler for `PreCreateForRenderEvent`. Leave unmapped types to the original component. Never map a type back to `ViewsTheme:Captcha:Legacy` because that would recurse.

```php
public function onPreCreateForRender(PreCreateForRenderEvent $event): void
{
    if ($event->getName() !== 'ViewsTheme:Captcha:Legacy') {
        return;
    }

    $props = $event->getInputProps();
    $component = $this->componentsByType[$props['type']] ?? null;
    if ($component !== null) {
        $event->setRenderedString($this->renderer->createAndRender($component, $props));
    }
}
```

The child component must accept the forwarded `type` and `formId` and render the plugin's challenge and validation hooks. Keep the built-in components for standard types so hooks such as `data-basic-captcha` and `data-basic-captcha-options` survive. Verify server rejection and retry with each challenge.

- **Theme-owned form violations.** Overrides of `storefront/utilities/form-violation.html.twig` no longer customize theme inputs, input groups, checkboxes, radios, selects, switches, textareas or `Privacy:Note`. Move changes to `Form:Violation`, including its `message` block and `formViolations`, `violationPath`, `violationLabel` props.

#### Skip targets and error pages

- **Skip targets.** Move customization of `storefront/component/skip-target.html.twig` into `Skip:Target` for `Cms:CategoriesOverview`, `Cms:CrossSelling`, `Cms:ProductGroupsTab` and the product slider bridge.
- **Error pages.** Under `storefront/page/error/`, both templates still extend core. In `error-404.html.twig`, `base_content` mounts `Page:NotFound`. In `error-maintenance.html.twig`, `error_maintenance_body_inner` mounts `Page:Maintenance`. Move overrides of `not_found_error_content`, `error_maintenance_header`, `error_maintenance_main`, `error_maintenance_footer` and similar inner blocks. Retain the maintenance CMS slot.

### 6. Update JavaScript and CSS integrations

#### CSS and CVA overrides (#220)

| Previous property | Replacement |
|---|---|
| `--vi-duration` | `--vi-filter-group-duration`, `--vi-filter-chip-duration` or `--vi-dropdown-duration` on the corresponding component |
| `--vi-active-color` | `--vi-navigation-active-color` on the bar and flyout |
| `--vi-hover-bg` | `--vi-search-suggest-hover-bg` on search suggestions |
| `--vi-blur` | `--vi-backdrop-blur` |
| `--vi-z` | `--vi-fullscreen-z` for gallery overlays or `--vi-search-z` for search |
| `--vi-symbol-fs` | `--vi-currency-fs` |
| `--vi-fade-duration` | `--vi-scroll-duration` |

- **CVA slots.** Remove `label` from `Account:Action`, `divider` and `dividerLabel` from `Account:Menu`, `summaryFooter` from `Cart:Drawer:Footer` and `remove` from `LineItem:Header`.
- **Component classes.** Preserve the new `vi-*` root classes when replacing `base`. Use `track:class` on `Form:Switch` and `playIcon:class` on `Cms:Video`. Replace `--vi-selection-py`, `--vi-selection-px` and `--vi-selection-radius` overrides with utilities in `Form:Selection`’s root CVA. Remove imports of the retired `component/product` stylesheet.
- **CMS styles.** Keep the scoped `<style>` blocks and matching `data-cms-section-id`, `data-cms-block-id` and `data-cms-app-block-id` attributes in copied templates. The block background stays on the wrapper and its margins become padding on the direct `.vi-cms-block__container` child. The app grid applies only to the fallback renderer.

#### Form submissions and captcha consent

- **Cancelled form submissions.** A previously cancelled submit no longer sets submitting state or emits `ViewsTheme:Form:Handler:Submit`. Hidden captcha-owned validation controls are excluded. Listeners relying on every attempted submit need a separate native event strategy.
- **reCAPTCHA consent.** Missing default cookie consent blocks submission, exposes the consent message and dispatches `showCookieBar`. Retain the captcha plugin hooks, `data-validation="grecaptcha"`, `data-captcha-consent-message` and `removeLoader`.
- **Shared AJAX form implementation.** `NewsletterForm` now extends `AjaxForm`. Child subclasses overriding the old `_show()` or `_shouldReset()` internals need review against `_handleResponse()`. Preserve the captcha-owned submit interception and `onFormResponse` dispatch with JSON-stringified response details.
- **Newsletter.** Remove the stale call to `sw_csrf()` (already unavailable in 2.2.2), the nonexistent `newsletter.placeholderMail` usage and unconditional privacy assumptions. Privacy follows `core.loginRegistration.requireDataProtectionCheckbox` with `contact.privacyNoticeTextModal` or `contact.privacyNoticeInformation`. Explicit caller overrides remain supported.
- **Feedback CSS.** `.form-field-feedback:not(:has(*))` → `.form-field-feedback:not(:has(> :not([hidden])))`. Checkbox/radio feedback visibility and invalid-icon coloring are corrected. Review injected feedback wrappers and hidden children.

#### Cart, reorder and wishlist events

Read `url` from the reorder `ViewsTheme:Cart:Add` payload. It carries the form action. Ordinary buy events still pass `formData` and `source`. Keep the drawer opening policy separate from the request.

- **Wishlist JS contracts.** New `pruneGuestIds(ids)`, `ViewsTheme:Wishlist:Changed` action `prune`, and queued `ViewsTheme:Wishlist:Merged` with `{ count }`. `removeCard` controls immediate card removal and reload when the last card disappears.

#### Buy-box replacement and review links

- **CMS buy box.** The new `storefront/element/cms-element-buy-box.html.twig` mounts `Cms:BuyBox`. Outside `product_detail`, an element-specific variant switch uses `frontend.cms.buybox.switch`, returning HTML and emitting `ViewsTheme:Cms:BuyBox:Replace` with `elementId`, `html`, `focusId`. The product detail page retains `frontend.detail.switch`. Preserve `pageType` and `elementId`.
- **Rating interaction.** Plain counts become links when `reviewsTabId` is supplied. The target uses `review-tab-{productId}` and activates the relevant tab or accordion.

#### Navigation and search

- **Desktop navigation.** The configured home entry appears, using the translated home name or `general.homeLink`. `data-navigation-id` is present on relevant controls and flyout entries. Active IDs and ancestor paths drive `data-active="true"` and `aria-current`. Preserve the new `home` and `homeLabel` slots.
- **Drawer folder markup.** Folder pseudo-links using `href="#"` become non-link labels. Folders with children retain submenu interaction. Audit `a`-specific selectors and click assumptions.
- **Search term lifecycle.** `Search:Bar` sets `searchTerm` by route. Search action seeds from the search URL using `searchPagePath`. Empty strings are preserved separately from `null`. Native `search` events and below-minimum-length resets synchronize suggestions immediately. Custom overlays should preserve the term through open/close payloads.
- **Skip links and accessible names.** Preserve `header-main-search-input`, `main-navigation-menu`, `product-listing`, accessible icon-only detail labels, visually hidden login labels and quantity `aria-describedby` associations.

#### Cookie and drawer focus

- The floating `Cookie:Bar` uses a fixed `div.vi-cookie-bar` wrapper with `data-component="ViewsTheme:Cookie:Bar"`. Replace `data-visible` selectors with the native `hidden` attribute on that wrapper. Move the focus target to the inner `section.vi-cookie-bar__card` and retain `role="region"`, `tabindex="-1"` and its translated `aria-label`.
- **Cookie bar focus.** `show()` → `show(event)`. Initial display no longer moves focus. A `showCookieBar` document event still requests focus except on the privacy page.
- **Cookie manager focus.** Opening saves the trigger and focuses the dialog. The shell receives `tabindex="-1"`. Tab and Shift+Tab trap correctly from the shell. Closing restores focus.
- **Cart drawer focus and event isolation.** Restore focus to the actual opener, falling back to the header cart control. Menu and filter actions react only to the drawer instance they own. Preserve the event element and identity checks.
- **Cookie integration clarification.** `showCookieBar`, `hideCookieBar`, `CookieConfiguration_Update`, `CookieConfiguration/requestConsent` and `ViewsTheme:Cookie:Manager:Request` are the relevant hooks. `[data-cookie-permission]` and core PluginManager cookie instances were already absent from the theme architecture.

#### Reduced motion and nested accordions

- **Reduced-motion popovers.** The filter body loses unconditional `d-flex`. Flex display applies to open popovers or visible stacked panels. Closed-state opacity and visibility move outside the motion preference query. Audit child rules forcing `display:flex`, opacity or visibility.
- **Accordion ownership and visibility.** Nested accordion events are limited to the closest owning component. Panel expansion now follows `:not([inert])` instead of an ancestor matching `:has([aria-expanded='true'])`. Preserve `inert`, ownership and the panel structure in custom accordions.

#### Google Analytics and third-party plugins

Keep the theme’s `layout_head_javascript_tracking` override when customizing the head. It mounts `ViewsTheme:Analytics` once. Calling the parent block or adding another Google tag can duplicate tracking. Review the [GA4 and GTM settings](docs/features/analytics.md) for each sales channel.

- Remove copied hidden line items, tracking markers, analytics-only classes and the inline finish script. Keep the order number in the visible title metadata, the breadcrumb’s accessible label and `data-product-information` for the wishlist.
- Preserve the component options on product boxes, listing results, the cart page and the fetched drawer body. Both checkout links can be replaced during refreshes.
- Buy forms use normal submit handling and `ViewsTheme:Cart:Add`. Replace observers of form submissions and legacy search events with [`ViewsTheme:Analytics:Event`](docs/features/analytics.md#public-event). An add event contains the confirmed increases for all requested products, including variants on other pages.
- With an external consent manager, [provide explicit grants](docs/features/analytics.md#consent) on each page and send changes immediately. Disabling Shopware’s cookie bar grants nothing. Enhanced Conversions also requires advertising consent.

Verify an initial listing, an AJAX replacement, cart and drawer actions, checkout method changes and a finish-page reload. Check the behavior before granting consent and after revocation.

### 7. Review plugin and CMS configuration

Record the intended behavior per sales channel before rollout.

#### New plugin settings

These are the four additions in `src/Resources/config/config.xml`.

| Key | Default | To keep the 2.x layout |
|---|---|---|
| `ViewsTheme.config.stickyHeader` | `false` | Leave off for a scrolling header. Enable to keep the standard header visible on desktop and mobile, including the cart page. |
| `ViewsTheme.config.footerNewsletterActive` | true | Disable the new row above logos and columns. Check the `newsletter` block, CVA slot and nest in `Page:Footer`. |
| `ViewsTheme.config.productDetailProductNumberActive` | true | Disable the SKU while retaining the header. |
| `ViewsTheme.config.checkoutAddProductByNumberFormActive` | false | Leave off to omit the cart form. |

#### CMS settings

- **Buy box.** The header previously defaulted to visible. Leave `viewsTheme.value.showProductHeader` absent or enabled to keep it. Disable it for layouts with their own heading. Explicit `showHeader` wins.
- **Gallery.** Fullscreen was always enabled. Set `fullScreen` to boolean true on each gallery that should retain it. Missing or false hides the button.
- **Product boxes and listings.** Previously ignored non-empty `displayMode` values now set `data-product-display-mode`. Check `contain`, `cover` and `stretch` (maps to `fill`). `standard` sets the image aspect ratio to auto except on `.layout-image`. Compare with existing child fit and ratio rules.

#### Core and channel settings

- Review `core.listing.allowBuyInListing` for tax notes and enable `core.cart.openOffcanvasAfterAddToCart` to retain automatic opening after add.
- Check translated `homeEnabled` and `homeName` for the newly rendered home link. Review active analytics, order tracking and consent. Verify that Enhanced Conversions only sets user data for an eligible purchase with explicit advertising consent.

#### Privacy, revocation and guarantees

- **Minimal footer revocation.** New conditional `revocation` block and nest, with `showRevocation` and `revocationUrl`. Check configured revocation page and button visibility.
- **Privacy wording.** The default snippet depends on `requireCheckbox`. Without a checkbox it uses `general.privacyNoticeInformation` instead of `general.privacyNoticeTextModal`. New `requiresTermsOfService=true` and `modalId='legalGuaranteeNoticeModal'`. Account conversion and applicable newsletter/CMS callers opt out of terms-related rendering.
- **Legal guarantee notice.** Preserve `legal_guarantee`, `legal_guarantee_modal` and forwarded `legal_guarantee_inline`. Review `core.cart.showLegalGuaranteeNotice` and `core.cart.showLegalGuaranteeNoticeInline`. Inline registration/checkout content, modal links and graphic sizing affect custom layouts.

Check `core.basicInformation.revocationRequestPage` and `core.basicInformation.showRevocationButton` for the minimal footer. Check `core.loginRegistration.showLegalGuaranteeNotice` for registration as well.

#### Social images and JSON-LD

Social images still prefer the product image. Otherwise Open Graph and Twitter use `sw-logo-desktop` then `page-logo`. Organization JSON-LD uses only `sw-logo-desktop`. Configure both logos and check the rendered metadata.

The product page drops the Product scope, description and availability microdata. Enable `JSON_LD_DATA` and clear cache in step 9. Check child markup for duplicate Product data. `Cms:ProductName` can still emit `itemprop="name"` with the flag off.

### 8. Review snippets and translations

Remove `viewsTheme.product.unavailable` references in every locale. There is no replacement key. The newsletter dropped its use of the nonexistent `newsletter.placeholderMail`. Review child translations for privacy, labels, list-price savings, revocation, guarantee notices, order downloads and accessible names.

For administration overrides, check the new buy-box configuration keys `themeOnlyInfo`, `labelShowProductHeader` and `helpTextShowProductHeader` in `src/Resources/app/meteor-app/snippet/en-GB.json` and `de-DE.json`.

### 9. Refresh the plugin and rebuild the storefront

After deploying the compatible packages and child code, run from the shop root.

```bash
bin/console plugin:refresh
bin/console plugin:update ViewsTheme
bin/console cache:clear
```

For shops adopting JSON-LD, also run the following.

```bash
bin/console feature:enable JSON_LD_DATA
bin/console cache:clear
```

Have a maintainer or deployment pipeline build the storefront and compile the theme using the project's workflow. A typical sequence follows. Agents working under [this repository's rules](docs/conventions/agent-workflow.md) must leave builds to that workflow.

```bash
bin/build-storefront.sh
bin/console theme:compile
```

### 10. Verify the upgraded shop

Test the storefront at 375px and 1280px or wider. Compare guest and signed-in flows, failed forms, AJAX refreshes, keyboard navigation and consent states. Test all CMS mappings, error pages, pricing and order history. Verify one add request and one analytics event per tracked buy, valid structured data and no unexpected browser, network, Twig or container errors.

Use the scenarios under `tests/Unit/Resources/views/`, `tests/Unit/Service/`, `tests/js/components/` and `tests/js/modules/` for targeted regressions.

## Rolling back to 2.x

Restore the previous child code, lock and compatible parent package together. Restore channel configuration, CMS layouts, feature flags and matching compiled assets. Refresh plugin information, clear the cache and repeat the critical storefront checks. No plugin-class SQL reversal is needed.

## Further reading

- [Extending ViewsTheme](docs/extending.md) and [CMS inheritance](docs/features/cms.md)
- [Addresses](docs/features/address.md), [product cards](docs/features/product-box.md) and [buy boxes](docs/features/buy-container.md)
- [Analytics](docs/features/analytics.md), [cookie consent](docs/features/cookie.md) and [SEO](docs/features/seo.md)
- [Configuration](docs/configuration.md) and [deployment](docs/getting-started.md)
