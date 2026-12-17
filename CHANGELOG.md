# 3.0.0

**Upgrade notes**
- **Minimum Shopware version:** ViewsTheme now requires Shopware `>= 6.7.16` (`shopware/core` and `shopware/storefront` `^6.7.16`), required for the GARAN guarantee label route and the `sw_garan_label_link` filter (#200)
- `Order:Reorder` now posts to Shopware's `frontend.checkout.cart.reorder` route (via XHR, `url` = form `action`) instead of `frontend.checkout.line-item.add`, and no longer renders hidden `lineItems[…]` inputs (the `items` block was removed). Child themes that override `Order/Reorder.html.twig` or relied on those inputs must be adjusted. The reorder action is now hidden when no ordered product is available in the sales channel anymore, like in core (#182)
- `Product:Listing:Results` now exposes its `empty` block via `{% vi_block empty %}` instead of `{% block empty %}` so parent components (such as `Wishlist:Listing`) can override it with `<twig:block name="empty">`, and the `Wishlist` owner root is no longer rendered with `hidden` (it now uses `d-contents` so `Wishlist:MergeHint` can display). Child themes overriding `Product/Listing/Results.html.twig` with `{% block empty %}` or relying on `[hidden]` on `.vi-wishlist` must be adjusted (#185)
- Registration (account, checkout and customer group registration) now posts `salutationId`, `accountType` and `title` top-level instead of `billingAddress[…]`, like core. `Account:Form:Personal` has a new `prefixPersonalFields` prop (default `true`) that `Account:Register` sets to `false` for the billing personal block. Child themes or plugins that read `billingAddress[salutationId]`, `billingAddress[accountType]` or `billingAddress[title]` from the registration request must read the top-level fields (#183)
- `ViewsTheme:Address` now renders the lines of the new `ViewsTheme:Address:Format` component in the country address format, so the output follows `country.translated.addressFormat` (for the default format, salutation, title, state and phone number are no longer shown). The field blocks keep their names and are forwarded (`salutation`, `title`, `firstName`, `lastName`, `company`, `department`, `street`, `additionalLine1`, `additionalLine2`, `zipcode`, `city`, `countryState`, `country`, `phone`), but the combined `fullName` block, the per-field CVA slots and the per-field nest attributes (`street:class`, …) were removed; style lines through the `format` nest (`format:cva`, `format:line:class`). `Address:Manager:Item` and `Address:Manager:Item:Hero` render `Address` in their `label` and leave `description` empty (#183)
- `Pagination:Item` now defaults `ownerComponent` to `null` (`Pagination` still passes its own `ownerComponent`, default `ViewsTheme:Product:Listing`). An item without owner keeps the native link navigation. Templates that mount `Pagination:Item` directly for a product listing must pass `ownerComponent` (#183)
- The full footer now starts with a newsletter row (`Page:Footer:Newsletter` in the new Footer block `newsletter`) that mounts `Newsletter:Form` above the payment/shipping logos and the footer columns. Shops that do not want a footer subscribe form disable it with the new plugin config option "Show newsletter subscribe form in the footer" (`ViewsTheme.config.footerNewsletterActive`); default on (#184)
- `Form:Handler` no longer calls `setSubmitting(true)` or emits `ViewsTheme:Form:Handler:Submit` when a core captcha plugin has already cancelled the submit (reCAPTCHA), ignores the hidden inputs owned by the core captcha plugins in its validity check, and blocks the submit of forms with reCAPTCHA while the cookie consent for it is missing (like core form validation). Listeners of `ViewsTheme:Form:Handler:Submit` on forms with reCAPTCHA no longer receive the cancelled attempt (#184)
- `Newsletter:Form` now uses the core newsletter privacy wording (`contact.privacyNoticeTextModal` / `contact.privacyNoticeInformation`, no terms of service) and shows the privacy checkbox only when `core.loginRegistration.requireDataProtectionCheckbox` is on, like core; the email field has no placeholder anymore (the `newsletter.placeholderMail` snippet does not exist in core). Callers that pass `privacy:requireCheckbox` or `privacy:snippet` keep their values (#184)
- `.form-field-feedback` is now also hidden when all of its children are `hidden`, not only when it is empty (#184)
- Product prices on the product page, product cards and cross-selling now follow core: a list price shows its saving (for example "(20% saved)") and hidden "Sale price" / "Regular price" labels for screen readers, a lowest price (regulation price) replaces the list price as the reference for the saving and the discount badge, and "From" prices no longer show a struck list price. In `Product:Price` the CVA slot `listPrice` no longer strikes the price through; the strike-through moved to the new slot `listPriceValue`. Child themes that style `listPrice` should check their overrides (#186)
- Product cards now show the tax and shipping note when "Buy in listing" (`core.listing.allowBuyInListing`) is on, like core: `Product:Box` `priceShowTaxNote` now defaults to `null` (from the setting) instead of `false`. Pass `false` to keep it hidden (#186)
- The buy box now shows the product number by default (new plugin setting `productDetailProductNumberActive`, default on). Turn the setting off to keep the previous look (#186)
- The review count in the buy box is now a "3 reviews" link that opens the reviews tab (#186)
- The buy box delivery information is now rendered by the new `Product:DeliveryInformation` component instead of the core `component/delivery-information.html.twig` include. Child themes that extended blocks of that core template for the buy box must override the component instead (#186)
- The CMS buy box element is now rendered by the new storefront bridge `storefront/element/cms-element-buy-box.html.twig` and the `Cms:BuyBox` component. A variant change in a buy box outside the product page (for example on a landing page) now stays on the page through `frontend.cms.buybox.switch` instead of opening the variant's detail page (#186)
- `Product:BuyContainer` `showHeader` is now nullable (`null` = CMS buy box setting, otherwise on), and the class has a new constructor dependency (`cms_slot.repository`). Child classes that override the constructor must pass it (#186)
- The image gallery CMS element now honours its "fullscreen" setting (core default: off). Gallery elements with the setting off lose the fullscreen button the theme showed before; turn the setting on to keep it. All other gallery settings are still ignored (#186)
- Products without a displayable image (no media, or only 3D media) now show a placeholder in the product gallery, like core, instead of an empty gallery (#186)
- The theme icon styles (`--icon-size` / `--icon-color` sizing and the `--svg` mask) now apply only to theme icons (`span.icon:empty` from `vi_icon` CSS mode, `svg.icon` from SVG mode). Core `sw_icon` icons (`span.icon > svg`) keep the core styles and size (22px). The unused `components/icon/icon.html.twig` macro was removed. Custom markup that relied on the theme `.icon` rule for non-empty spans must style itself (#188)
- `Cms:Section` renders background media like core as `img.cms-section-background.media-mode--{mode}` (thumbnails via `sw_thumbnails`) instead of an inline `background-image` / `background-size` style; the `backgroundImage` prop was replaced by `backgroundMedia` (media entity). Child themes that passed `backgroundImage` or styled the inline background must be adjusted (#188)
- Product videos in `Gallery:Slide` and `Product:Cover` are rendered by the new `Media:Video` component instead of the core `utilities/video.html.twig` include (same attributes; the `<video>` now carries the class `vi-media-video`). Child themes that extended blocks of that core template must override the component instead (#188)
- The wishlist delivery information on product cards is rendered by the new `Wishlist:DeliveryInformation` component instead of the core `component/wishlist/delivery-information.html.twig` include. Child themes that extended blocks of that core template must override the component instead (#188)
- The 404 page (`storefront/page/error/error-404.html.twig`, block `base_content`) and the maintenance page (`storefront/page/error/error-maintenance.html.twig`, block `error_maintenance_body_inner`) now render the new `Page:NotFound` and `Page:Maintenance` components. Child themes that override inner core blocks of these pages (for example `not_found_error_content`, `error_maintenance_header`, `error_maintenance_main`, `error_maintenance_footer`) must override the components instead (#188)
- Open Graph and Twitter images on pages without a product image now use `sw-logo-desktop` and fall back to `page-logo`. Product pages still use the product image. The product page no longer emits Product microdata (`itemscope` Product, `itemprop="description"` on `Product:Description`, availability `itemprop` on `Product:DeliveryInformation`). Enable JSON-LD with `bin/console feature:enable JSON_LD_DATA` and then `bin/console cache:clear`. The JSON-LD Organization `logo` is still only `sw-logo-desktop` (#202)
- `Captcha:Legacy` no longer includes `storefront/component/captcha/{type}.html.twig`. For `honeypot`, `basicCaptcha`, `googleReCaptchaV2` and `googleReCaptchaV3` it renders the matching theme component. Any other type renders nothing, so a plugin captcha on theme forms (`Account:Register`, `Account:Convert`, `Newsletter:Form`) no longer appears until `Captcha::entry()` maps it to a theme component. Child themes that changed those captchas by overriding the Storefront templates must override the theme components instead (#198)

**Changelog**
- All core CMS elements now use theme components, including media, consent-gated videos, category navigation and listings. Plugin and app elements retain their template fallback (#198).
- Contact, newsletter and revocation request forms in CMS pages now use theme components. If your child theme customizes these forms, move the overrides to `Cms:Form` and its field components (#194)
- The desktop navigation shows a Home link when the sales channel enables it, and highlights the active category and its parent path in the bar and flyout (#189)
- Folder categories in the mobile navigation drawer no longer use a `#` link. Folders with children still open their submenu; folders without children are text (#189)
- Opening the search overlay on the search page restores the current search term (#189)
- Shopware's GoogleAnalytics plugin can track the theme storefront: hidden line items, remove and begin-checkout controls, shipping and payment methods, the order number, enhanced conversions, product-box and listing hooks, the search-page term, and the core `add_to_cart` event from the buy form. The cart drawer does not emit offcanvas `view_cart` or `begin_checkout`, because it is not core `OffCanvasCart`. Three plugin limits (inner Storefront blocks, `sw-*` theme keys, third-party add-to-cart forms) are documented and not shimmed (#189)
- Hidden line items follow Shopware 6.7.17: only `good` items, promotion codes as `.hidden-line-item-coupon`, `positionPrice` and `unitPrice`, `data-variant` and `data-line-item-id`, and the block is omitted when analytics is inactive. Add-by-number sits in `.cart-add-product-container` so `add_to_cart` fires (#189)
- A cart-page refresh swaps the hidden line-item block and keeps the same checkout link, so `begin_checkout` still fires after a promotion, quantity change, or removal. The cart drawer swaps that block too (#189)
- Removable promotions (such as voucher codes, including free-shipping vouchers) can now be removed directly from the cart page and cart drawer (#182)
- Line item quantity controls and remove buttons are now evaluated independently, so non-stackable items remain removable and non-removable items keep their quantity selector (#182)
- Line item prices in the account order history now format in the order's currency instead of the active sales channel currency (#182)
- Nested line items (such as bundles or custom products) now render inside a collapsible accordion below their parent item in the cart, checkout, and order history (#182)
- Digital products with granted downloads now display download links in the account order history, and digital products with a maximum purchase quantity above 1 keep their quantity selector unlocked in the cart (#182)
- Product features in cart, checkout, and order line items now format attributes (including dates and measurement units), properties, custom fields, and reference prices like Shopware core (#182)
- Fixed the tax status note in the cart drawer footer so gross carts show the gross tax information instead of always showing net tax information (#182)
- Cart errors, warnings, and notices (such as minimum order values or unavailable shipping and payment methods) are now surfaced in the cart drawer and during cart page AJAX refreshes (#182)
- The cart drawer now respects Shopware's "Open offcanvas cart after adding a product" setting (`core.cart.openOffcanvasAfterAddToCart`); when disabled, adding a product updates the cart badge without opening the drawer (#182)
- The checkout customer comment is now stored in sessionStorage instead of localStorage and is cleared automatically when the order is submitted, so comments from earlier orders no longer carry over to subsequent checkouts (#182)
- Fixed payment method selection and flash messages on the edit-order / complete-payment page: the order's selected payment method is now preselected and submitted instead of the active sales channel context's payment method, and session flash messages are now displayed at the top of the page (#182)
- Added an optional add-product-by-number form below the line items on the cart page, controlled by the new setting `checkoutAddProductByNumberFormActive` (default off) (#182)
- The account order history now shows the tracking codes of all deliveries, linked to the shipping method's tracking URL when it is a valid http(s) URL (#182)
- Reorder in the account order history now uses Shopware's core reorder route, so availability, variants, and extensions are handled by the core (#182)
- The guest wishlist page now loads saved products through a theme component (`Wishlist:GuestPage`, newest first, up to 100 items) without relying on core wishlist plugins, and automatically prunes product IDs that are no longer available (#185)
- Account wishlist pagination now loads subsequent pages via XHR for logged-in customers (#185)
- Wishlist product cards now display the manufacturer and delivery information, and unfavouriting a product removes its card immediately (reloading the page once the last card is removed) (#185)
- Fixed the wishlist empty state so the empty-wishlist illustration and message render when no products are saved (#185)
- Pages using the minimal header (such as checkout and account order pages) now mount the wishlist owner so guest wishlists merge immediately after login, and a dismissible notice informs customers when guest items have been merged into their account wishlist (#185)
- The profile page now lists all salutations, and shows company fields only when core does (account type selection on, company-only registration or a business customer); the department is no longer shown there and the VAT ID is required when the billing country requires it (#183)
- Registration and customer group registration now store the selected salutation, account type, company and VAT IDs; invalid VAT IDs are rejected and a failed customer group registration re-renders the customer group form (#183)
- The account order history pagination now navigates between pages (#183)
- Editing an address keeps its saved state, and the state field is shown whenever the country displays or requires a state (#183)
- Guest sessions show only "Create account" and "Close guest session" in the account menu and sidebar, and the profile hides the credential and delete sections for guests (#183)
- Address book create/edit forms now show server-side violations at the fields and keep the entered values (#183)
- Postal code and VAT ID patterns of the selected country are applied client-side like core (#183)
- The address book form and the separate shipping address of the registration offer optional company and department fields when the account type selection is off (#183)
- New `ViewsTheme:Address:Format` component renders addresses in the country address format without core templates; account, address book, order, checkout and address manager addresses use it (#183)
- Order documents are listed newest first, support DocumentV2 document files and keep the configured filename suffix (#183)
- Fixed `Newsletter:Form` failing to render (it called the removed `sw_csrf()` Twig function); `lint:twig` passes again (#184)
- `Newsletter:Form` now resets reCAPTCHA after every response by dispatching `onFormResponse` like core, so a new token is requested after a server error (#184)
- Fixed the submit button staying disabled after an unsolved reCAPTCHA v2 on registration, guest conversion and other theme forms; solving the captcha now submits the form (#184)
- Forms with reCAPTCHA now show the core message to accept the technically required cookies and open the cookie bar when that consent is missing, instead of posting an empty token (#184)
- The basic captcha no longer triggers a browser validation error for its hidden check input (#184)
- CMS form elements (contact, newsletter, revocation request) now show their field violations and captcha messages, style the privacy and terms links as inline links and mark a failed reCAPTCHA v2 like core (#184)
- Tiered prices show the list price, saving and lowest price per tier, like core (#186)
- The purchase unit and reference price ("Content: 0.5 Litre (€19.98 / 1 Litre)") are now shown on the product page and on product cards (#186)
- The list price affix settings (`core.listing.beforeListPriceSnippetKey` / `afterListPriceSnippetKey`) are now rendered around list prices (#186)
- Sold-out closeout products show only "No longer available", like core: the restock hint and the theme notice "This product is currently not available." are no longer shown in the buy box (#186)
- Graduated price rows no longer add a hidden "Regular price:" screen reader label, like the core tier table (#186)
- The quantity input in the buy box now has the core screen reader description (#186)
- New option "Show product header" in the administration for the CMS buy box element (default on); when off, the buy box omits the product name, product number and rating (#186)
- New plugin setting "Show product number on the product page" (`productDetailProductNumberActive`, default on) (#186)
- Clicking the review count in the buy box opens the reviews tab and scrolls to it (#186)
- The 3D/AR viewer for spatial media is not supported yet; such media are skipped in the product gallery (#196)
- Docs: product cards show no description by default, the CMS box setting `displayMode` is not supported, and gallery zoom/magnifier is a deliberate non-goal (#186)
- Core icons (CMS image slider arrows, staging banner, basic captcha refresh button in CMS forms, noscript notice) no longer render as filled squares (#188)
- Invalid form fields show the feedback icon in the danger colour again instead of black (#188)
- The 404 and maintenance pages show the core illustrations again, the maintenance page shows the theme logo, and both pages are theme-owned components with the core texts (#188)
- CMS section background images load responsive thumbnails like core instead of the original file (#188)
- Gallery videos without a media title use the product name as their title, like core (#188)
- The minimal footer shows the revocation button, like Shopware core, when a revocation page is set and the revocation button setting is on (#187)
- The privacy note without the data-protection checkbox now uses the core information wording (`general.privacyNoticeInformation`) instead of the agreement wording. This is a text change. Callers that pass a snippet keep it, and the checkbox wording is unchanged (#187)
- The legal guarantee notice is shown on the order confirmation page and in the registration privacy note, like Shopware core: a paragraph that opens a modal, or an inline block when the inline variant is on (#187)
- The inline legal guarantee notice is shown in the main column below the line items, and the notice graphic scales to that column and to the modal (#187)
- The legal guarantee link in the terms block is underlined, like the cancellation policy and the general terms and conditions (#187)
- Skip links to search, main navigation and the product listing now land on the desktop search button, the main navigation and the product listing (#201)
- The icon-only product details link on product cards now has an accessible name (`listing.boxProductDetails`) (#201)
- The email and password fields in the header login keep their labels for screen readers (`account.loginMailLabel`, `account.loginPasswordLabel`) (#201)
- The cookie bar no longer takes focus when it appears on page load, so the first Tab stop is the skip link. Opening the bar later (`showCookieBar`) still moves focus to it (#201)
- Opening the cookie settings drawer moves focus into the drawer. Tab and Shift+Tab stay inside it, including when focus is on the dialog. Closing it, including with Escape, returns focus to the control that opened it: the button in the cookie bar, a cookie-settings link, or the control that sent `ViewsTheme:Cookie:Manager:Request` (#205)
- Opening the cart drawer moves focus into the drawer, from the header cart button and after adding a product. Tab and Shift+Tab stay inside it. Closing it, including with Escape or the close button, returns focus to the control that opened it. If that control was re-rendered and is gone, focus returns to the header cart button (#207)
- The header menu button and the filter button only update `aria-expanded` and take focus when their own drawer closes. Opening or closing the cart drawer no longer marks those buttons expanded or moves focus to them (#207)
- Pages without a product image now share the shop logo (`sw-logo-desktop`, then `page-logo`) as `og:image` and `twitter:image`. Structured data is JSON-LD only: the incomplete Product microdata on the product page was removed. Enable it with `bin/console feature:enable JSON_LD_DATA` and a cache clear. The JSON-LD Organization logo still uses `sw-logo-desktop` only (#202)
- Products with a manufacturer guarantee now show the EU GARAN label on the product page and on product line items (cart, cart drawer, checkout register, confirm, order finish, and the account order). On the product page the label expands inline. On line items it opens a modal loaded from the storefront route. A product without a guarantee shows nothing (#200)
- Fixed filter group popovers staying visible on a `layout=bar` listing when `prefers-reduced-motion: reduce` is active. Closed groups stay hidden, and only the opened chip's panel is shown. Reduced motion skips the fade (#211)
- Server-side form errors render through `Form:Violation` (same snippets, field name and violation path as Shopware) on theme fields and the privacy note, and the message is visible (#198)
- Skip links on the product slider, cross-selling, categories overview and product groups tab render through `Skip:Target` (#198)
- Honeypot and reCAPTCHA keep the core markup hooks on the theme components. `Captcha:Legacy` no longer includes Storefront captcha templates (#198)

# 2.2.2

**Changelog**
- Fixed variant parent product pricing in listings and search: the "From" prefix now also appears when the parent shares the cheapest variant's price while other variants differ, and parent rule prices no longer overwrite the cheapest variant price

# 2.2.1

**Changelog**
- Registered the Meteor Admin App (`src/Resources/app/meteor-app`) as an npm workspace in the root `package.json` with a single root `package-lock.json`, so `shopware-cli` and `bin/build-administration.sh` automatically install and hoist its runtime dependencies (`vue`, `vue-i18n`, `@shopware-ag/meteor-*`) during CI and local Administration builds without per-shop configuration

# 2.2.0

**Upgrade notes**
- **Minimum Shopware version:** ViewsTheme now requires Shopware `>= 6.7.14` (`shopware/core` and `shopware/storefront` `^6.7.14`) for Meteor Admin App support.
- The Administration UI for ViewsTheme's exclusive CMS elements now ships as a Meteor Admin App (`src/Resources/app/meteor-app/`), and the custom `views-theme-settings` module and `views-theme-icon` component were removed in favor of a direct shortcut to Shopware's native plugin configuration (`sw.extension.config`). Administration snippets moved from `src/Resources/app/administration/src/snippet/` to `src/Resources/app/meteor-app/snippet/`. Rebuild the Administration (`bin/build-administration.sh`) when updating.
- `Product:Carousel` no longer sets an inline `style="--vi-carousel-item-w: …"` on its root element. It now accepts an optional `slotId` prop and emits a scoped `<style>` rule targeting `[data-cms-element-id="…"]`. Custom templates mounting `Product:Carousel` directly with `itemWidth` must also pass `slotId` (or set `--vi-carousel-item-w` via CSS).

**Changelog**
- New "Product groups tab" Shopping Experiences block and element (`views-product-groups-tab`, Commerce category): display multiple dynamic product groups or categories as tabs, each with a product carousel and an optional "Go to category" button (#180)
- New "Categories overview" Shopping Experiences block and element (`views-categories-overview`, Commerce category): display selected categories as linked cards with image (or placeholder) and title in a responsive grid (#180)
- Shopping Experiences section layout settings now include per-viewport horizontal and vertical padding (Padding X / Padding Y) and a semantic background theme selector (`Default`, `Light`, `Dark`, `Primary`, `Secondary`) (#180)
- ViewsTheme settings in the Administration now open Shopware's native plugin configuration screen directly via Settings → Extensions → Views Theme (#180)
- Added an extending guide (`docs/extending.md`) for child themes and plugins (#181)

# 2.1.0

**Upgrade notes**
- The variants grid form no longer uses Shopware's `data-add-to-cart`. Its `VariantsGrid:Container` JS now sends the form through the theme cart (`ViewsTheme:Cart:Add`), so the cart drawer opens after adding. Child themes that override the grid's `form` block and still set `data-add-to-cart="true"` must remove it.
- `ViewsTheme:Cart:Add` accepts an optional `url`. When it is set, the cart posts the form data there instead of to `frontend.checkout.line-item.add`.
- `page.extensions.viewsTheme.variantsGrid` is now a `Webflare\ViewsTheme\Struct\VariantsGrid` instead of an `ArrayStruct`. Twig access (`variantsGrid.variants`, …) is unchanged; PHP code that read it with `->get('…')` must use the getters.
- Child themes that override the `buy` block of `Product:BuyContainer` and mount `VariantsGrid:Container` themselves should also pass `selectedOptionIds` and `optionsParameter` from `variantsGrid`. Without them a filtered link shows the right rows but no checked filter options.
- `VariantsLoader::extractConfiguratorGroups()` was removed. The grid columns now come from the option groups of all visible variants (`VariantsLoader::loadOptionGroupsByParentId()`), and `VariantsLoader` takes `property_group_option.repository` as a second argument.
- While rows load, the `is-loading` class is set on the grid form (`.variants-grid-form`) instead of `.variants-grid-container`, so the new filter stays usable. Child theme styles for the old selector must move.
- `Navigation:Bar` no longer renders the `vi-navigation-bar__list` `<ul>`: the items sit directly in the `<nav>`, which now carries the flex layout (`flex-wrap align-items-center gap-1`). `Navigation:Bar:Item` renders a `<div>` instead of an `<li>`. Child themes that pass the `list` CVA key or `list:` attributes to the Bar, or style `.vi-navigation-bar__list` / `li.vi-navigation-bar-item`, must move them to the root or `.vi-navigation-bar-item`.

**Changelog**
- The variants grid can be filtered: one dropdown per option group (for example color and size) where several options can be selected. Only matching variants are listed, entered quantities are kept, and the filtered page can be shared as a link
- The promotion code field in the cart page sidebar and cart drawer can be turned off in the plugin settings
- The revocation notice above the terms of service on the checkout confirmation page can be turned off in the plugin settings
- Adding products from the variants grid on the product page works again: the selected variants are added to the cart and the cart drawer opens (#178)
- The labels and help texts of the theme settings now come from Administration snippets instead of inline translations in `theme.json`, which Shopware 6.7 deprecates. They read the same in English and German (#156)

# 2.0.0

**Upgrade notes**
- **Breaking change:** ViewsTheme moved from Fyrst to Webflare. The Composer package is now `webflare/views-theme` and the PHP namespace is `Webflare\ViewsTheme`. Shops that run 1.x must switch the Composer package and update the plugin row in the database once, after the new code is deployed and before `plugin:refresh`. Without that step the theme is not loaded and `plugin:refresh` fails. Follow the upgrade guide: https://github.com/webflare-sh/views-theme/blob/master/UPGRADE-2.0.md
- PHP code and service configuration in child themes or plugins that refer to `Fyrst\ViewsTheme` classes or service IDs must use `Webflare\ViewsTheme` instead. Twig, SCSS, JS and snippet overrides need no changes. The theme assignment, theme settings and plugin configuration are kept.
- The default theme credit in the footer now links to webflare.sh. Shops that pass their own `brand` keep theirs.

**Changelog**
- ViewsTheme is now published by Webflare: Composer package `webflare/views-theme`, repository https://github.com/webflare-sh/views-theme
- The footer theme credit reads "Webflare" and links to https://webflare.sh

# 1.1.5

**Upgrade notes**
- Child themes can now change ViewsTheme's Bootstrap Sass variables (button and input radius, padding, font sizes, colors, spacers, breakpoints, ...) from a file listed before `@ViewsTheme` in their `style` list. Values that a child theme already set there, and that had no effect before, now apply. A child theme's `$utilities` map is merged with ViewsTheme's utilities instead of being ignored.

**Changelog**
- Child themes can override the button and input radius and the other Bootstrap settings of ViewsTheme without patching the compiled CSS

# 1.1.4

**Upgrade notes**
- The Shopping Experiences product slider and the product page cross-selling now render the theme carousel instead of the Shopware slider. The slider settings for autoplay, speed, border, vertical alignment, display mode and arrow position are no longer used. Template overrides of the inner `element_product_slider_*` blocks no longer apply; extend `Product:Carousel` or the new `element_product_slider_carousel` block instead.
- Cross-selling on the product page now uses the theme tabs (`Cms:CrossSelling`). Template overrides of the inner `cms_element_cross_selling_*` blocks no longer apply; extend `Cms:CrossSelling` instead.
- The image gallery now uses the theme carousel for its slides. The `ViewsTheme:Gallery:Canvas` JS component (`Canvas.js`, `goTo`) was removed: call `select(index)` on the `Gallery` instead. `Gallery:Canvas` nests changed from `track:*` to `carousel:*`, `item:*` and `slide:*`. `Gallery:Slide` no longer has the `total` prop or a slide role and label; the wrapping carousel item has them, and its label now reads "1 of 6" instead of "Show image 1 of 6".

**Changelog**
- New product carousel for the product slider and cross-selling: swipe or scroll through products, with previous/next buttons that hide when all products fit
- The product image gallery shares the carousel's swipe track. It looks and works as before: thumbnails and dots follow your swipes, and the current image stays in place when the window is resized or the phone is rotated
- Cross-selling tabs and their products are shown on every screen size; on phones they no longer move into a side panel
- The browser console no longer logs the "Init method has to be implemented." warning on category listings and other pages with filters or the newsletter form

# 1.1.3

**Upgrade notes**
- The `Navigation:Flyout` JS component (`Flyout.js`) and its open/close events were removed. `Navigation:Bar` now owns the flyouts. Overrides that hooked into the Flyout component must hook into `Navigation:Bar` instead.
- The navigation flyout route now only accepts a 32-character hex category id.

**Changelog**
- The navigation flyout now closes when you hover a menu item without a flyout or empty space in the bar
- Product filters appear on category listings again. CMS elements receive the page context again, so they no longer render blank and hide their block

# 1.1.2

**Upgrade notes**
- **Behaviour change:** the storefront logo no longer uses the inherited Storefront `sw-logo-desktop` / `sw-logo-tablet` / `sw-logo-mobile` fields. Set `page-logo` in the theme Media settings. If `page-logo` is empty, the bundled Views logo is shown. Favicon and Open Graph images are unchanged and still use the Storefront `sw-logo-*` fields.
- **Removed:** the `/vi/search/overlay` route (`frontend.views-theme.search.overlay`) and the `overlayUrl` prop of `Search:Action`. The search overlay now ships with the page. Overrides that changed the overlay through that route must extend `Search:Overlay` instead.

**Changelog**
- Empty `page-logo` now renders the bundled Views logo instead of the Shopware demo logo from `sw-logo-*`
- The Figtree font is preloaded, so it starts loading right away instead of after the theme stylesheet
- The product image gallery no longer misplaces the image when a product has only one
- The navigation drawer, navigation flyout, fullscreen gallery, category listing and category filter drawer responses are now HTTP-cached, so they open faster on repeat requests
- The cart drawer opens as soon as you click it and shows a loading spinner until the cart is loaded
- The search overlay opens instantly, with no request to the server

# 1.1.1

**Changelog**
- Lazily loaded overlays, drawers, the address manager, and the navigation flyout open on the first click, including on a cold production asset load

# 1.1.0

**Upgrade notes**
- Theme settings were renamed and regrouped. Colors, fonts and logos set in version 1.0.0 are not carried over: check the theme settings after updating and enter them again
- The theme no longer has separate tablet and mobile logos, a share icon, a favicon or a tertiary color setting
- Rebuild and recompile the storefront and administration assets after updating

**Changelog**
- Theme settings are grouped into Colors, Typography and Media tabs, with new options for status colors, header, body and footer backgrounds, border color, corner radius, spacing, icon sizes, heading sizes and breakpoints
- Logo width can be set separately for mobile, tablet and desktop
- Redesigned header: language and currency switches sit with the header actions on large screens
- Redesigned footer with newsletter sign-up, shop address and contact buttons for phone, email and the contact form (new shop information settings)
- Redesigned cookie bar and cookie settings, which now open in a drawer
- Redesigned back-to-top button
- Redesigned cart page with an optional shipping cost calculation in the cart sidebar and cart drawer (plugin setting)
- Checkout register, confirm and success pages share one layout, with selection cards for payment and shipping methods that show shipping prices
- Optional delivery date range in the checkout summary (plugin setting)
- Addresses are changed in a redesigned address manager during checkout
- The minimal checkout header links back to the cart
- Login and registration share one page with tabs
- Customers can filter their order history by status and date and repeat a past order
- Redesigned customer account pages
- Redesigned variant selection on the product page, with a notice and restock hint when a product cannot be bought
- Restyled active filter chips and filter reset
- Shopping Experiences: section spacing can be set per viewport in the layout editor
- Dedicated Views Theme settings page in the administration, with a plugin icon and a theme preview image
- Redesigned form fields, checkboxes and radio buttons

# 1.0.0

**Changelog**
- First stable release of the ViewsTheme storefront for Shopware 6.7.11 and newer
- Redesigned product listing, product detail, cart, checkout, account, and footer
- Product listing includes filters, sorting, and pagination
- Product detail page includes an image gallery, buy box, and reviews
- Optional variants grid on the product page for adding several variants to the cart (plugin setting)
- Optional preferred delivery date on checkout, stored on the order (plugin setting)
- Cart can be opened in a drawer and edited on its own page
- Search opens in an overlay; desktop navigation uses a flyout and mobile navigation uses a drawer
- Shoppers can switch language and currency
- Addresses can be managed in checkout and in the customer account
- Wishlist is supported
