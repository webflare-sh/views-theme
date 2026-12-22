# Variants grid

Paginated variants grid on product detail pages for products with variants.

## Features

- Automatically shows a variants grid on any product detail page that has variants (when active)
- Dynamic columns based on the product's configurator groups
- Variant filter: one multi-select dropdown per option group; only matching rows are shown (see [Variant filter](#variant-filter))
- Quantity input for each available variant
- Single "Add all to cart" button
- Server-side filtering of rows with zero quantity via a dedicated controller
- Seamless lazy-loading pagination via JavaScript fetch (`VariantsGrid:Pagination` → theme `Pagination`)
- Preserved quantities across pagination pages and filter changes
- Theme [cart drawer](cart-drawer.md) opens and the header badge updates after adding variants (`ViewsTheme:Cart:Add`)
- Configurable rows per page via plugin configuration
- Unavailable variants are rendered as disabled rows
- Color/option media rendered as swatches where applicable (`Column:Options` CVA `swatch`)
- Footer actions chrome via Container CVA `actions`

## Configuration

Open the plugin configuration in the Shopware administration:

| Setting | Config key | Default |
|---------|------------|---------|
| Active | `ViewsTheme.config.variantsGridActive` | off |
| Rows per page | `ViewsTheme.config.variantsGridRowsPerPage` | `10` |
| Show preview column | `ViewsTheme.config.variantsGridShowPreviewColumn` | on |
| Show product number column | `ViewsTheme.config.variantsGridShowProductNumberColumn` | on |

Both column options apply to the table header and every row, including AJAX-paginated page loads.

See [Configuration](../configuration.md).

## Styling

The grid uses `table-sm` for compact cells. Headings wrap at normal word boundaries, and `text-nowrap` keeps the unit price heading and each price on one line. The quantity group preserves its intrinsic minimum width with `min-width: min-content`. The grid sets `--vi-quantity-input-field-min-w` to `48px` for three-digit quantities (default `0px`, px only). If the table still exceeds the buy box width, `.table-responsive` allows horizontal scrolling.

`Container.cva.twig` owns the table, headings, status and submit classes. The quantity memory uses the native `hidden` attribute. The row availability variant keeps the existing unavailable class. Color swatches use a validated hex fill and a title. The shared stylesheet exposes `--vi-variants-preview-w`, `--vi-variants-swatch-size`, `--vi-variants-border`, `--vi-variants-color-border`, `--vi-variants-loading-opacity` and `--vi-variants-unavailable-opacity`.

## How it works

### Buy container integration

The variants grid is rendered inside `Product:BuyContainer` (`components/Product/BuyContainer.html.twig`) in the `buy` block when the grid is active and has variants. The buy-widget bridge forwards `page.extensions.viewsTheme.variantsGrid` (attached by `ProductPageSubscriber`). See [Buy container](buy-container.md).

`variantsGrid` is a `Webflare\ViewsTheme\Struct\VariantsGrid`:

| Field | Container prop | Content |
|-------|----------------|---------|
| `variants` | `variants` | Rows of the current page (filtered) |
| `groups` | `groups` | Every option group of the product's visible variants, with all of its options. Drives the table columns and the filter |
| `pagination` | `pagination` | `VariantsGridPagination` (page, limit, filtered total) |
| `parentId` | `parentId` | Parent product id |
| `pageParameter` | `pageParameter` | `variantsPage` |
| `selectedOptionIds` | `selectedOptionIds` | Option ids of the active filter (only ids that belong to the product) |
| `optionsParameter` | `optionsParameter` | `variantsOptions` |

A child theme that overrides the `buy` block and mounts `VariantsGrid:Container` itself must pass `selectedOptionIds` and `optionsParameter` too, otherwise a filtered URL renders the right rows but unchecked filter options.

### Row quantities

Each available row starts at zero (unselected). Single-purchase digital variants can switch between zero and one. A row is unavailable if Shopware marks it unavailable or its purchase limit falls below the minimum. Keep `aria-disabled="true"` and `data-product-id` on unavailable rows so a refresh clears any previous selection for that product.

The first increment selects `minPurchase`. Further increments add `purchaseSteps` up to the last valid quantity within the configured maximum, calculated maximum and 10,000-unit request limit. Decreasing from the minimum clears the row. For a minimum of 3, step of 2 and maximum of 8, the choices are 0, 3, 5 and 7.

Keep `data-min-purchase` and `data-purchase-steps` on the number input in child overrides. The native `min` stays at zero, so the HTML `step` falls back to one when the purchase minimum is not divisible by the step size. The stepper and grid share the same rules for typed values and quantities saved across pages. Positive values below the minimum rise to it and higher values round down to the nearest allowed quantity. The grid restores selections before mounting refreshed controls.

### Grid state (server)

`VariantsGridLoader::load(parentId, request, context)` is the single source for both the PDP (`ProductPageSubscriber`) and the load XHR. It reads `variantsPage` and `variantsOptions` from the request, loads the option groups (`VariantsLoader::loadOptionGroupsByParentId`: terms aggregation on the visible variants' `options.id`, then the options with `group` and `media`, sorted like the listing property filter), counts and loads the filtered page, and clamps the page to the filtered page count.

It returns `null` only when the product has no visible variants and no filter is set. A filter that matches no variant still returns a grid without rows, so the filter and its reset stay on the page.

### Variant filter

`VariantsGrid:Filter` renders above the table (Container `filter` block, prop `showFilter = true`). It reuses the listing filter chrome without the listing store: per group a `Filter:Group` (toggle chip with a selection count) + `Filter:Group:Collapse` (popover) + `Filter:MultiSelect:Options` (checkbox chips with color / media swatches), and one `VariantsGrid:Filter:Reset` ("Reset all", hidden while nothing is selected).

| Rule | Behaviour |
|------|-----------|
| Within a group | OR (`EqualsAnyFilter('optionIds', …)`) |
| Across groups | AND (one filter per group) |
| URL | `variantsOptions=id\|id` (shareable, SSR-rendered); unknown ids are ignored |
| Change | Filter emits `ViewsTheme:VariantsGrid:Filter:Change` `{ source, optionIds }`; Container reloads page 1 and pushes the URL. The dropdown stays open, so several options can be picked in a row |
| History | Back / forward restores rows and checkbox state (`Filter.setValues`), without pushing a new entry |
| No match | `VariantsGrid:Empty` (info alert, `role="status"`) is shown below the table header |
| Quantities | Kept for rows that are filtered out and still submitted on add to cart (same as rows on other pages) |
| Announce | Live region reads `variantsGrid.filter.results` ("Variants found: %total%") after a filter change, `variantsGrid.pagination.pageLoaded` after a page change |

The filter sits outside the grid form, so its checkboxes are never posted and stay usable while rows load (`is-loading` / `aria-busy` are set on the form).

### Custom controller

The grid form posts to a dedicated controller:

```
frontend.checkout.variants-grid.add
```

The controller validates the whole `lineItems` collection before creating any cart items. Send 1–200 rows with a unique product `id` (32 lowercase hex digits), a matching `referencedId`, `type=product` and an integer `quantity` from 1 to 10,000. A quantity of `0` marks an unselected row and never adds an item. Malformed requests return HTTP 400. The server sets `stackable` and `removable` to true and ignores extra fields.

On submit, `Container.js` cancels the native POST, writes hidden inputs for quantities set on other pages, and emits `ViewsTheme:Cart:Add` with the form `FormData` and `url` = the form `action`. The theme `Cart` owner posts it to `frontend.checkout.variants-grid.add` (not core `line-item.add`), then the [cart drawer](cart-drawer.md) opens and the badge updates. With consent, [analytics](analytics.md) reports a single `add_to_cart` containing all submitted variants whose quantity increased in the cart, including rows on other pages. `redirectTo` / `redirectParameters` stay in the form for no-JS; `Cart` strips them before the fetch.

The same controller also provides an AJAX endpoint for lazy pagination:

```
frontend.checkout.variants-grid.load
```

The JSON response `{ rows, pagination, page, total }` contains the rendered rows and pagination HTML for `variantsPage` and `variantsOptions`, the clamped page number and the filtered total. The server always renders the following UX components through `ComponentHtmlRenderer`. Omit the template parameters. For compatibility each accepts only its exact internal path. Any other value returns HTTP 400.

| Component | Optional parameter | Only accepted value |
|-----------|--------------------|---------------------|
| `ViewsTheme:VariantsGrid:Rows` | `rowsTemplate` | `@ViewsTheme/components/VariantsGrid/Rows.html.twig` |
| `ViewsTheme:VariantsGrid:Pagination` | `paginationTemplate` | `@ViewsTheme/components/VariantsGrid/Pagination.html.twig` |

In a child theme, use a [Twig component event subscriber](../extending.md#twig-component-events) matching the component name. Call `PreRenderEvent::setTemplate()` with the child template so the initial page and subsequent AJAX loads use the same override.

### Storefront JavaScript

Co-located `VariantsGrid/Container.js` (`ShopwareComponent` on `data-component="ViewsTheme:VariantsGrid:Container"`) handles button-state management, AJAX pagination and filtering (one in-flight request; a newer one aborts the older), history, quantity preservation across pages and filters, the empty state, error feedback, and the add-to-cart submit (`addEvent` option, default `ViewsTheme:Cart:Add`). Options `pageParameter` / `optionsParameter` come from `data-component-options`.

`VariantsGrid/Filter.js` owns the checkboxes, the per-group counts and the reset button, and exposes `getValues()` / `setValues(ids)`.

### Hooks

| Component | Attribute |
|-----------|-----------|
| Grid container | `data-component="ViewsTheme:VariantsGrid:Container"` |
| Variant filter | `data-component="ViewsTheme:VariantsGrid:Filter"` |
| Filter reset | `data-component="ViewsTheme:VariantsGrid:Filter:Reset"` |
| Empty state | `data-component="ViewsTheme:VariantsGrid:Empty"` |
| Filter change event | `ViewsTheme:VariantsGrid:Filter:Change` `{ source, optionIds }` |
| Quantity input | `data-component="ViewsTheme:QuantityInput"` |
| Pagination slot | `data-action="pagination"` |
| Quantity memory | `data-action="memory"` |
| Buy submit | `button[type="submit"]` |
| Error | `[role="alert"]` |
| Live region | `[aria-live]` |

See [JavaScript conventions](../conventions/javascript.md).

## Key source files

| Area | Path |
|------|------|
| Controller | `src/Controller/VariantsGridController.php` |
| Grid state | `src/Service/VariantsGridLoader.php` |
| DAL reads | `src/Service/VariantsLoader.php` |
| Grid struct | `src/Struct/VariantsGrid.php` |
| Pagination struct | `src/Struct/VariantsGridPagination.php` |
| Page subscriber | `src/Subscriber/ProductPageSubscriber.php` |
| JS | `src/Resources/views/components/VariantsGrid/Container.js`, `Filter.js` |
| Templates | `src/Resources/views/components/VariantsGrid/` |
