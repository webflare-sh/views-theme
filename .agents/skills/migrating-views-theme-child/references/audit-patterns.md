# Audit a ViewsTheme child theme

Run these commands from the child root in one shell. Define the helper first.
Exit status 1 means no matches. Investigate higher statuses. Repeat for ignored source
directories with `--no-ignore` where needed. Exclude dependencies and built files.
Search authorized sibling integrations separately.

```bash
audit_theme() {
    rg --hidden -n \
        -g '!.git' \
        -g '!vendor' \
        -g '!node_modules' \
        -g '!dist' \
        -e "$1" .
}
```

## A. Inventory every override

```bash
rg --files --hidden \
    -g '!.git' -g '!vendor' -g '!node_modules' -g '!dist' |
rg 'storefront/(element/|component/|page/|utilities/|layout/)|components/|\.cva\.twig$|services\.(xml|ya?ml)|snippet/|config\.xml|composer\.json'
```

This catches full template copies where the removed API name may be absent from the file body.

## B. Composer and PHP contracts

```bash
audit_theme 'webflare/views-theme|shopware/(core|storefront)|BuyContainer|cms_slot\.repository|ProductPrice(Data|Resolver)|ComponentData|AbstractComponentController|ownerComponent|showHeader'
```

Review constructors, `parent::__construct()`, property redeclarations, service arguments, DTO factories and controllers.

## C. Reorder and orders

```bash
audit_theme 'Order[:/]Reorder|frontend\.checkout\.(line-item\.add|cart\.reorder)|lineItems\[|block\s+items\b|name=.items.|productAvailability|Order[:/](Documents|SummaryItem|ItemDetails)|filenameSuffix|trackingUrl'
```

Classify `lineItems[…]` and `frontend.checkout.line-item.add` by form owner. Ordinary product buy forms still require them.

## D. Line items and nested accordions

```bash
audit_theme 'LineItems?|vi-line-item|quantityInput|showQuantitySelect|showRemoveButton|displayMode|stackable|removable|referencePrice|Accordion|vi-accordion|nestingLevel'
```

Review coupled action conditions, custom feature renderers, currency propagation, nested layouts and inert-state styling.

## E. Cart and checkout

```bash
audit_theme 'Cart[:/]|vi-cart|openOnActions|openOffcanvasAfterAddToCart|checkoutAddProductByNumberFormActive|customerComment|localStorage|sessionStorage|paymentMethod|shippingMethod|confirm-payment|Checkout[:/]'
```

Check `Cart:Page` grid ownership, checkout-link preservation, storage listeners, payment selection, hidden values and drawer behavior.

## F. Wishlist and pagination

```bash
audit_theme 'Wishlist|wishlist|\.vi-wishlist\[hidden\]|block\s+empty\b|name=.empty.|Listing[:/]Results|listitem|data-product-information|Pagination|listingComponent|listingSelector'
```

Review empty blocks, direct pagination mounts, hidden-root assumptions, guest-page customizations and wishlist event consumers.

## G. Registration request names

```bash
audit_theme 'billingAddress\[(salutationId|accountType|title)\]|billingAddress|shippingAddress|salutationId|accountType|prefixPersonalFields|prefixedName|vatIds|violationPath|formViolations|requestedGroupId|cardTitle|errorRoute'
```

Include PHP request readers, Twig field names, JS selectors, validation paths, test fixtures and form serializers.

## H. Account and address forms

```bash
audit_theme 'Account[:/]|Address[:/]|showOptionalCompany|companyRequired|showDepartment|showVat|vatRequired|block\s+company|name=.company.|stateDisplayed|zipcode|vat-id|countryState'
```

Inspect both company branches, department/VAT handling, guest visibility and country-option markup.

## I. Address blocks, CVA slots and nests

```bash
audit_theme 'fullName|vi-address|Address\b|(?:title|company|department|street|additionalLine[12]|zipcode|city|countryState|country|phone|firstName|lastName|salutation)\s*:|format:|vi_define_(cva|attrs)|vi_(class|attrs)\('
```

This includes `street:class`, `fullName:class`, CVA declarations, nested forwarding and direct styling. Restrict conclusions to address components and address callers.

## J. Forms, captcha and newsletter

```bash
audit_theme 'Form[:/]Handler|onFormResponse|removeLoader|preventNative|setSubmitting|checkValidity|data-validate-hidden|captcha|Captcha|grecaptcha|sw_csrf|Newsletter|newsletter|_shouldReset|_show\b|form-field-feedback|invalid-feedback|Privacy[:/]Note'
```

Review cancelled-submit handling, AJAX subclasses, consent checks, custom captcha types, validation and feedback styling.

## K. Product price and action contracts

```bash
audit_theme 'listPrice|list-price|hasListPrice|regulationPrice|displaySalePrice|discountPercent|priceShowTaxNote|allowBuyInListing|Product[:/](Price|Box|PurchaseUnit|Rating|Action|Configurator|DeliveryInformation)|viewsTheme\.product\.unavailable|unavailable|restock|reviewsTabId'
```

Check `listPrice` wrapper styling separately from the `listPriceValue` slot, as well as custom price data, snippets and rating targets.

## L. Buy box, gallery and media

```bash
audit_theme 'productDetailProductNumberActive|showProductHeader|BuyBox|buy-box|frontend\.(detail|cms\.buybox)\.switch|Gallery|gallery|full[Ss]creen|fallbackTitle|Media[:/]Video|Product[:/]Cover'
```

Audit direct component mounts and custom variant-switch handlers.

## M. CMS settings and new ownership

```bash
audit_theme 'backgroundImage|background-image|background-size|backgroundMedia|Cms[:/]|cms-|data-product-display-mode|vi-product-cover|vi-image-(ar|fit)|displayMode|Carousel|ImageSlider|tns-|data-(base-slider|image-slider|product-slider|cms-video|cms-gdpr)|revocationRequest|slotId|formType'
```

Replace legacy slider hooks and generated navigation styles with `ViewsTheme:Carousel` and its control and dot slots. Review media entities, responsive background markup, product-image fit, CMS plugin hooks and custom form types.

## N. Storefront inheritance

```bash
audit_theme '(sw_)?(extends|include|embed|use|import)|@Storefront|@ViewsTheme|element_|not_found_error|error_maintenance|base_content|cms_content|product_listing|page_wishlist|skip-target|form-violation|delivery-information|utilities/video|icon/icon'
```

Use a multiline pass for split inheritance statements:

```bash
rg --hidden -n -U \
    -g '*.twig' -g '!vendor' -g '!node_modules' \
    'sw_extends\s+[^%]*(cms-element-|captcha/|error-|form-violation|skip-target|delivery-information|utilities/video|search-pagelet|product/listing)' .
```

Compare every matched outer and inner block against the v3 parent. Search for direct includes as well as extensions.

## O. Icons, footer and legal notices

```bash
audit_theme '\.icon\b|--icon-|--svg\b|sw_icon|vi_icon|feedback-icon|Footer|footerNewsletterActive|revocation|[gG]uarantee|[gG]aran|legal_guarantee|requireCheckbox|requiresTermsOfService|privacyNotice'
```

Review removed macro imports, non-empty icon spans, legal and guarantee customizations.

## P. Navigation, search, cookie and accessibility

```bash
audit_theme 'Navigation|navigation-id|data-active|aria-current|Search|searchTerm|_preservedTerm|setTerm|minChars|skip|aria-label|aria-expanded|showCookieBar|hideCookieBar|Cookie|cookie-permission|Drawer|focusTrap|popover|reduced-motion|vi-filter|vi-dropdown'
```

Identify legacy PluginManager assumptions alongside new focus, term persistence and visibility dependencies.

## Q. SEO and structured data

```bash
audit_theme 'JSON_LD_DATA|item(scope|prop|type)|schema\.org|og:image|twitter:image|sw-logo-desktop|page-logo|layout_head_meta|product-detail'
```

Review duplicate Product scopes, missing structured data, logo configuration and child metadata overrides.

## R. GA4, JS events and DOM hooks

```bash
audit_theme 'Analytics|gtag|dataLayer|beforeFormSubmit|[Ss]ubmit|Cart:Add|add.to.cart|hidden-line-item|line-item-remove|begin-checkout|cart-add-product|finish-ordernumber|header-search-input|product-box|payment-method|shipping-method|data-(sku|variant|product-id|line-item-id|component)|PluginManager|OffCanvasCart'
```

A supplementary hook scan covers accessibility, nested slots and GA4-specific details:

```bash
audit_theme 'header-main-search-input|main-navigation-menu|product-listing|brand-name|breadcrumb-title|wishlist-empty|data-cart-page-main|data-nested|data-captcha-consent-message|data-validation|data-search|searchPagePath|CookieConfiguration_Update|vi_block|twig:block|parent\('
```

## Interpret the results

Read every override, including copies with no matching lines. Compare both parents.
Resolve dynamic includes, decorators, PHP arrays, JS options and omitted defaults.
Identify the owner before changing any shared name. Never substitute globally.
Record each candidate in the [findings table](migration-checklist.md).
