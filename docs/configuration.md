# Configuration

ViewsTheme has two configuration surfaces: **plugin config** (system config) and **theme config** (`theme.json`).

## Plugin configuration

Defined in `src/Resources/config/config.xml` (the schema and defaults). Editable through Shopware's native plugin configuration screen (`sw.extension.config`), reachable via **Settings → Extensions → Views Theme** (direct shortcut registered on the `settingsItems` store in `src/Resources/app/administration/src/main.ts`) or **Extensions → My Extensions → ViewsTheme → Configure**.

Admin changes need an administration build (`bin/build-administration.sh`), run by the human.

### Shop information

Theme-owned contact data for the footer company column. The theme does **not** read contact fields from `core.basicInformation.*` (the admin has no phone field and the company card is behind a feature flag). Exceptions: the shop name (`core.basicInformation.shopName`, else the sales channel name) and CMS page links such as the contact form (`contactPage`). Every field is optional and renders nothing when empty; plugin config can be overridden per sales channel.

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.shopInfoStreet` | string | – | Street line |
| `ViewsTheme.config.shopInfoZipcode` | string | – | Zip code (shares a line with city) |
| `ViewsTheme.config.shopInfoCity` | string | – | City |
| `ViewsTheme.config.shopInfoPhone` | string | – | Phone (`tel:` link) |
| `ViewsTheme.config.shopInfoEmail` | string | – | Email (`mailto:` link) |

See [Footer](features/footer.md#contact-data).

### Header

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.stickyHeader` | bool | `false` | Keeps the standard header visible while scrolling on desktop and mobile, including on the cart page. |

Enable **Keep header visible while scrolling** globally or per sales channel. The [sticky header](features/navigation-bar.md#sticky-header) setting leaves the minimal header used for checkout and order editing unchanged.

### Footer

Controls the newsletter row at the top of the full footer. Sales-channel aware like the other plugin config values.

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.footerNewsletterActive` | bool | `true` | Shows the newsletter subscribe form (`Page:Footer:Newsletter`) in the footer. When off, the Footer `newsletter` block renders nothing. A value that is not stored yet counts as on. See [Footer](features/footer.md) |

### Product page

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.productDetailProductNumberActive` | bool | `true` | Shows the product number in the buy box header (`Product:Header` → `Product:SKU`). A value that is not stored yet counts as on. See [Buy container](features/buy-container.md) |

### Variants Grid

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.variantsGridActive` | bool | `false` | Master toggle for the variants grid |
| `ViewsTheme.config.variantsGridRowsPerPage` | int | `10` | Max variant rows per page (`1`–`100`) |
| `ViewsTheme.config.variantsGridShowPreviewColumn` | bool | `true` | Show preview (image) column |
| `ViewsTheme.config.variantsGridShowProductNumberColumn` | bool | `true` | Show product number (SKU) column |

Column options apply to the table header and every row, including AJAX-paginated loads.

See [Variants grid](features/variants-grid.md).

### Delivery Date

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.deliveryDateActive` | bool | `false` | Master toggle for preferred delivery date |
| `ViewsTheme.config.deliveryDateCustomFieldKey` | string | `preferred_delivery_date` | Order custom-field key for the selected date |
| `ViewsTheme.config.deliveryDateMaxDays` | int | `30` | Max selectable days from today (`1`–`365`) |

See [Preferred delivery date](features/delivery-date.md).

### Checkout

| Config key | Type | Default | Description |
|------------|------|---------|-------------|
| `ViewsTheme.config.checkoutArrivalDateActive` | bool | `true` | Show `Checkout:ArrivalDate` on the confirm summary |
| `ViewsTheme.config.checkoutShippingCalculationActive` | bool | `true` | Checked by the callers `Cart:Page:Aside` and `Cart:Drawer:Body` before they render `Cart:Shipping` |
| `ViewsTheme.config.checkoutPromotionFormActive` | bool | `true` | Checked by the callers `Cart:Page:Aside` and `Cart:Drawer:Footer` before they render `Cart:Options` (promotion only there). Neither core nor the theme has a promotion field on checkout confirm |
| `ViewsTheme.config.checkoutAddProductByNumberFormActive` | bool | `false` | Checked by `Cart:Page` before it renders `Cart:AddProductForm` below the line item table (empty and filled cart, like core). The form posts to `frontend.checkout.product.add-by-number` with `redirectTo=frontend.checkout.cart.page`. See [add-by-number tracking](features/cart-page.md#analytics) |
| `ViewsTheme.config.checkoutRevocationNoticeActive` | bool | `true` | Show the "Please note the revocation policy" notice in `Checkout:Confirm:Tos`. Does not affect the `revocation` checkbox, which stays gated by `page.showRevocation` |

Never write `config('…') ?? true` for a bool: Twig compiles `??` to a truthiness test, so a stored `false` falls back to `true`. Test the value directly (`{% if config('…') %}`) and rely on the `config.xml` default.

See [Checkout confirm](features/checkout-confirm.md), [Cart page](features/cart-page.md), [Cart drawer](features/cart-drawer.md).

### Plugin icon

The extension list icon is `src/Resources/config/plugin.png` (256×256, transparent), linked through `extra.plugin-icon` in `composer.json`. It is the coloured Views mark (`#F87060`, no wordmark) rendered from the source `src/Resources/config/plugin.svg`. Regenerate after editing the SVG: `rsvg-convert -w 256 -h 256 plugin.svg -o plugin.png`. Shopware reads the icon on `plugin:refresh`.

## Theme configuration (`theme.json`)

Path: `src/Resources/theme.json`.

### Theme preview

`theme.json` `previewMedia` points at `src/Resources/theme-preview.png` (684×414, the Views mark and wordmark on `#faf5ee`), shown in the Theme Manager and the Shopping Experiences theme list. It is rendered from the source `src/Resources/theme-preview.svg`, which inlines the logo from `public/img/views-logo.svg`. Regenerate after editing the SVG: `rsvg-convert theme-preview.svg -o theme-preview.png`. Shopware imports the media on `theme:refresh` / plugin update, and only when the path changed or the theme has no preview yet, so re-importing an edited image under the same path needs the theme's preview media removed first.

### Design system (summary)

| Token | Value |
|-------|--------|
| Style | Modern Minimal |
| Font | Figtree (`font-family-base`) |
| Primary accent | `#F87060` (`primary`) |
| Secondary | `#71816D` (`secondary`) |
| Light / dark | `#faf5ee` / `#2E282A` |
| Base grid | 8px (SCSS spacing scale) |
| Icon sizes | `$icon-sizes` in `scss/override.scss`: 1→12px … 6→40px |
| Line heights | `$line-heights` in `scss/override.scss` (theme fields `line-height-tight` 1.25 / `line-height-normal` 1.5) → `--line-height-1` / `--line-height-2` |

Authoritative field defaults: `theme.json` / theme fields table below.

**Pale colors.** `scss/override.scss` emits `--{name}-pale` on `:root` for each `$theme-colors` key (`--primary-pale`, `--secondary-pale`, `--success-pale`, `--info-pale`, `--warning-pale`, `--danger-pale`, `--light-pale`, `--dark-pale`). Each token is `oklab(from var(--{name}) …)` with the same channel scale (`l * 1.34373`, `a * 0.07784`, `b * 0.12895`). `$prefix` is empty, so the names match Bootstrap’s `--primary` and the rest. The map is declared in that file, ahead of Bootstrap’s `!default`, with the same eight keys.

**Icon size utility** (Bootstrap `$utilities`, sets `--icon-size` for `.icon`):

| Class | Size |
|-------|------|
| `.icon-size-1` | 12px |
| `.icon-size-2` | 16px |
| `.icon-size-3` | 20px |
| `.icon-size-4` | 24px |
| `.icon-size-5` | 32px |
| `.icon-size-6` | 40px |

Responsive: `.icon-size-{breakpoint}-{n}` (e.g. `icon-size-2 icon-size-md-4`).

**Appearance utility** (Bootstrap `$utilities`): `.appearance-none` is the theme Bootstrap class for `appearance: none`.

**Text muted utility** (Bootstrap color utility): `.text-muted` sets `color` to the theme field `muted` (`$muted`, `#66605D`). `scss/_utilities.scss` merges that value into the color utility and generates the group again, after Storefront. Not responsive. `.text-opacity-*` does not tint it.

**Text decoration hover** (Bootstrap `$utilities`): `scss/_utilities.scss` sets `state: hover` on `text-decoration` and generates that group again. `.text-decoration-none-hover:hover` (and the underline and line-through variants) set `text-decoration` on hover. That beats `a:hover { text-decoration: underline }`. `.text-decoration-none` alone does not.

**Font family utility** (Bootstrap `$utilities`):

| Class | Declaration | Source |
|-------|-------------|--------|
| `.font-base` | `font-family: var(--body-font-family)` | `font-family-base` (Bootstrap `--body-font-family`) |
| `.font-headline` | `font-family: var(--heading-font-family)` | `headings-font-family` (`--heading-font-family` in `scss/base.scss`) |
| `.font-monospace` | `font-family: var(--font-monospace)` | Bootstrap monospace, kept |

Not responsive. Use these in CVA / `class` the same way as `.icon-size-*`.

**Column count utility** (Bootstrap `$utilities`, `grid-template-columns`):

The count is `$grid-columns` in `scss/overrides/_utilities.scss` (default `12`). The same variable is Bootstrap’s flex-grid column count.

| Class | Declaration |
|-------|-------------|
| `.grid-columns-1` … `.grid-columns-12` | `grid-template-columns: repeat(N, minmax(0, 1fr))` |

Responsive: `.grid-columns-{breakpoint}-{n}` (e.g. `grid-columns-2 grid-columns-lg-4`). Suggest results use `grid-columns-4`.

### Inheritance and assets

| Key | Value |
|-----|--------|
| `views` | `["@Storefront", "@ViewsTheme"]` |
| `style` | Override SCSS → Storefront Bootstrap → theme base SCSS |
| `script` | Storefront + compiled `views-theme.js` |
| `asset` | `app/storefront/src/assets` |

### Sass variables for child themes

`override.scss` and `scss/overrides/*.scss` run before `@StorefrontBootstrap`. Every Bootstrap variable they set ends in `!default`, so a child theme can set it first, in a file listed before `@ViewsTheme`:

```json
"style": [
  "app/storefront/src/scss/overrides.scss",
  "@ViewsTheme",
  "app/storefront/src/scss/base.scss"
]
```

```scss
// child theme: app/storefront/src/scss/overrides.scss
$btn-border-radius: var(--border-radius-pill);
$input-border-radius: var(--border-radius-pill);
```

| Variable | Rule |
|----------|------|
| Scalars and maps (`$btn-*`, `$input-*`, `$form-*`, `$spacers`, `$radii`, `$grid-breakpoints`, …) | `!default`. A child value replaces ViewsTheme's value, and a child map replaces the whole map |
| Derived values (`$container-padding-x`, `$container-max-widths`, `$form-select-focus-box-shadow`, …) | Computed from the variables above, so they follow a child's `$grid-gutter-width`, `$grid-breakpoints` or `$input-focus-box-shadow` |
| `$utilities` (`overrides/_utilities.scss`) | Starts as `() !default`, then ViewsTheme's entries are merged under it. A child's entries win per key; ViewsTheme's other utilities stay |

Core Shopware's Bootstrap variables also use `!default` and load after this file, so ViewsTheme's values still apply when no child theme sets them. A new variable assignment in these files must end in `!default` (or, for a map that other themes add to, merge like `$utilities`).

### Local fonts (Figtree)

Variable fonts live under `app/storefront/src/assets/fonts/` and are declared in SCSS (`scss/_fonts.scss` → imported from `base.scss`) via `$app-css-relative-asset-path`:

| File | Face |
|------|------|
| `figtree-var.woff2` | Figtree normal (weight 300–900) |
| `figtree-italic-var.woff2` | Figtree italic (weight 300–900) |

`storefront/layout/meta.html.twig` (`views_theme_font_preload`) preloads `figtree-var.woff2`. Without the preload, the browser only finds the font after it has parsed `all.css`. The `href` is `asset('assets/fonts/figtree-var.woff2', 'theme')` with the version query removed, so it equals the URL the `@font-face` resolves to and the browser reuses the preloaded response. The italic face is not preloaded. The preload is left out on the Vite dev server, which serves fonts from a different URL. If you rename the normal face in `scss/_fonts.scss`, update the preload too.

`theme.json` sets `font-family-base` to `'Figtree', sans-serif`. After adding or changing font files, run `bin/console theme:compile` (or rebuild storefront) so assets are copied into `public/theme/{id}/assets/fonts/`.

### Static asset CSS (Vite dev)

Icon-pack stylesheets under `app/storefront/src/assets/css/icons/` are linked from `storefront/layout/meta.html.twig`:

| Mode | How they load |
|------|----------------|
| Production | `asset(..., 'theme')` after `theme:compile` copies `asset` paths into the theme package |
| Vite dev (`make dev-storefront`) | Same `<link>`s point at source via the ViewsTheme Vite `/@fs/…/src/assets/css/…` URL (derived from the theme `main.js` script entry) |

There is no auto-reload for these files: edit + hard-refresh the storefront. Theme SCSS (`theme.json` `style`) still uses `/theme-scss/all.css` with full reload.

### Theme SCSS overrides

In `layout_head_theme_css_vars`, the head stylesheet maps [Carousel slide counts](features/carousel.md#slide-sizing) to `theme_config('breakpoint.' ~ point)` for `sm` through `xxl`, falling back to the [theme breakpoints](conventions/css-classes.md#theme-breakpoints). Each rule targets only tracks with the corresponding `data-vi-carousel-slides-*` attribute. The `md` rule also updates the gap used for column sizing to match `column-gap-md-4`. Keep this block in custom head overrides.

The [Slider](features/slider.md) element sets `--vi-cms-slider-aspect-ratio` per viewport with a `16 / 9` fallback. A positive whole-pixel maximum height sets `--vi-cms-slider-max-h` for that viewport and larger ones until overridden. **Auto** sets it to `none` while preserving the saved pixel value. With Auto off, a blank field inherits the previous setting and defaults to no limit. Slides without a usable image can set a custom background color through `--vi-cms-slider-slide-bg`. Use `carousel:navigation:class` for the [navigation row](features/carousel.md#autoplay) and `carousel:autoplay:class` for the Pause/Play icon button.

The [CMS image slider](features/cms.md) uses [Carousel](features/carousel.md). Configure arrow and dot placement, autoplay and speed on the CMS element. Set `--vi-slider-control-size` to change the button size and outside gutter together. Cover mode accepts a scoped pixel minimum through `--vi-slider-min-h`.

The utility map includes `min-w-0` and `min-h-0` for shrinkable grid and flex children. Control appearance, media fit and static visibility classes live in the component CVA slots. The default button underline offset is 4px.

Child themes using the previous component tokens can update their overrides as follows.

| Previous token | Current token |
|---|---|
| `--vi-blur` | `--vi-backdrop-blur` |
| `--vi-z` | `--vi-fullscreen-z` for the gallery and `--vi-search-z` for search |
| `--vi-symbol-fs` | `--vi-currency-fs` |
| `--vi-product-delivery-information-indicator-size` | `--vi-delivery-size` |
| `--fade-*`, `--vi-fade-duration` | `--vi-scroll-fade-*`, `--vi-scroll-duration` |
| `--preview-column-width`, `--swatch-size` | `--vi-variants-preview-w`, `--vi-variants-swatch-size` |
| `--swatch-border-color`, `--swatch-color-border-color` | `--vi-variants-border`, `--vi-variants-color-border` |
| `--loading-opacity`, `--unavailable-opacity` | `--vi-variants-loading-opacity`, `--vi-variants-unavailable-opacity` |

Interactive styles use component tokens for disclosure height, caret rotation, popover placement, drawer and modal motion, scroll visibility, selected tabs and check marks. Progress uses `--vi-progress-height` with a size variant fallback and `--vi-progress-width` on the fill.

Global token assigns that sit outside a single component live in `app/storefront/src/scss/_theme.scss`, imported last from `base.scss`. `theme.json` compiles that file after `@StorefrontBootstrap`, so the rules follow Bootstrap in the theme stylesheet. `.btn-light` is the pen Light Solid button: `--light` fill, `--border-color` stroke on rest, hover, and disabled, and an active stroke that follows `--btn-active-bg`. `.btn-outline-light` is the pen Light Outline button: white fill, `--border-color` stroke, `--body-color` label, `--light` hover, and `--border-color` active. It is excluded from the outline underline.

Breakpoints use `$grid-breakpoints` from `override.scss` via `@include media-breakpoint-up(...)`. Footer columns that open from `data-collapse-until` up use the `vi-collapse-until` mixin (attribute selector plus `media-breakpoint-up` for each named breakpoint except `xs`).

The compiled stylesheet provides brand colors and spacing (`--primary`, `--spacing-*`). Fields with `custom.css: true` supply additional properties in the document head. There is no separate utility compiler.

### Theme fields (admin)

Editable Views fields sit on their own theme-manager tabs. Storefront defaults stay on **General** (`tab` omitted). Each editable Views field uses `block: "default"` so the tab has no extra card title. Labels and help texts live only in the admin snippets (`src/Resources/app/meteor-app/snippet/{en-GB,de-DE}.json`), loaded at runtime without an admin build: tab labels under `sw-theme.ViewsTheme.{tab}.label`, field labels and help texts under `sw-theme.ViewsTheme.{tab}.{block}.{section}.{field}.label` / `.helpText` (block and section are `default`). `theme.json` has no `config.tabs` and no inline `label` / `helpText`: Shopware 6.7 deprecates inline translations and drops them in 6.8. A new field with a label adds both snippet keys in EN and DE.

Only `header-bg`, `footer-bg` and `page-logo` set `custom.css: true`. A dash means the flag is omitted. Fields marked **Fixed** have `editable: false` and no tab.

| Tab | Field | Type | Default | `custom.css` |
|-----|-------|------|---------|--------------|
| Colors | `primary` | color | `#F87060` | — |
| Colors | `secondary` | color | `#71816D` | — |
| Colors | `light` | color | `#faf5ee` | — |
| Colors | `dark` | color | `#2E282A` | — |
| Colors | `muted` | color | `#66605D` | — |
| Colors | `success` | color | `#4F8F64` | — |
| Colors | `info` | color | `#567896` | — |
| Colors | `danger` | color | `#C24E46` | — |
| Colors | `warning` | color | `#C9923A` | — |
| Colors | `body-color` | color | `#2E282A` | — |
| Colors | `headline-color` | color | `#2E282A` | — |
| Colors | `border-color` | color | `#E5DBD0` | — |
| Colors | `header-bg` | color | `transparent` | `true` |
| Colors | `body-bg` | color | `#FFFFFF` | — |
| Colors | `footer-bg` | color | `transparent` | `true` |
| Typography | `font-family-base` | text | `'Figtree', sans-serif` | — |
| Typography | `headings-font-family` | text | `'Figtree', sans-serif` | — |
| Media | `page-logo` | media | Empty | `true` |
| Media | `logo-width-mobile` | number | `120` | — |
| Media | `logo-width-tablet` | number | `120` | — |
| Media | `logo-width-desktop` | number | `140` | — |
| Fixed | `border-radius` | text | `6px` | — |
| Fixed | `border-radius-sm` | text | `3px` | — |
| Fixed | `border-radius-lg` | text | `8px` | — |
| Fixed | `border-radius-xl` | text | `12px` | — |
| Fixed | `border-radius-xxl` | text | `16px` | — |
| Fixed | `border-radius-2xl` | text | `20px` | — |
| Fixed | `border-radius-pill` | text | `50px` | — |
| Fixed | `h1-font-size` | text | `36px` | — |
| Fixed | `h2-font-size` | text | `28px` | — |
| Fixed | `h3-font-size` | text | `24px` | — |
| Fixed | `h4-font-size` | text | `20px` | — |
| Fixed | `h5-font-size` | text | `16px` | — |
| Fixed | `h6-font-size` | text | `14px` | — |
| Fixed | `line-height-tight` | text | `1.25` | — |
| Fixed | `line-height-normal` | text | `1.5` | — |
| Fixed | `spacing-2xs` | text | `4px` | — |
| Fixed | `spacing-xs` | text | `8px` | — |
| Fixed | `spacing-sm` | text | `12px` | — |
| Fixed | `spacing-md` | text | `16px` | — |
| Fixed | `spacing-lg` | text | `20px` | — |
| Fixed | `spacing-xl` | text | `24px` | — |
| Fixed | `spacing-2xl` | text | `32px` | — |
| Fixed | `spacing-3xl` | text | `40px` | — |
| Fixed | `spacing-4xl` | text | `64px` | — |
| Fixed | `spacing-5xl` | text | `80px` | — |
| Fixed | `icon-size-sm` | text | `12px` | — |
| Fixed | `icon-size-md` | text | `16px` | — |
| Fixed | `icon-size-lg` | text | `20px` | — |
| Fixed | `icon-size-xl` | text | `24px` | — |
| Fixed | `icon-size-2xl` | text | `32px` | — |
| Fixed | `icon-size-3xl` | text | `40px` | — |
| Fixed | `grid-columns` | number | `12` | — |
| Fixed | `sw-breakpoint-xs` | number | `0` | — |
| Fixed | `sw-breakpoint-sm` | number | `520` | — |
| Fixed | `sw-breakpoint-md` | number | `768` | — |
| Fixed | `sw-breakpoint-lg` | number | `1024` | — |
| Fixed | `sw-breakpoint-xl` | number | `1260` | — |
| Fixed | `sw-breakpoint-xxl` | number | `1600` | — |

`--header-bg` colors the main header and overlays the minimal header’s white background. `--footer-bg` overlays the light background of both footers. All four Media fields set `scss: false`. The full-width `page-logo` field supplies `--page-logo` when a logo URL is available. `Page:Logo` falls back to the bundled Views logo.

The three `logo-width-*` fields size the header logo only (`Page:Header:Main`). `storefront/layout/meta.html.twig` prints a `<style>` in `layout_head_theme_css_vars` that assigns `--vi-logo-w` on `.vi-header-main` in px per breakpoint (`theme_config('breakpoint.lg')` and `theme_config('breakpoint.xxl')`); `Page:Logo` reads it in `Logo.css`. `Page:Header:Minimal` does not assign it, so its logo stays auto width. Image source is independent of those widths: [Logo](features/logo.md).

`custom.css` on a theme field opts that field into a `:root` custom property in the document head (`--{field-name}`). It is independent of `scss`: omitted or `false` prints nothing, and `scss: false` still only skips the compiled SCSS variable. A top-level `css` key is invalid: the theme manager only accepts known field setters, and `custom` is the extension bag (`setCustom`). `layout_head_theme_css_vars` renders `views_theme_css_vars()` and does not emit Shopware’s `scss`-based set. `views_theme_css_vars()` reads the sales channel from the Twig `context` variable, and from `salesChannelContext` when that mail-template variable is present. It does not call `TwigContextHelper`, which Shopware adds in 6.7.12.

Form control focus is the inset stroke from `$input-focus-box-shadow` and `$form-select-focus-box-shadow` in `scss/overrides/_form.scss`. The input-group shell paints that same inset on `:focus-within` in `scss/_form.scss`.

### Icons

`theme.json` may define an `icons` property:

```json
"icons": {
  "pack": "bold",
  "mode": "css"
}
```

| Consumer | Role |
|----------|------|
| [`vi_icon`](twig/vi-icon.md) | Uses `pack` / `mode` as defaults when the second argument is omitted |
| `storefront/layout/meta.html.twig` | Links the CSS icon pack stylesheet when `mode` is `css` |

`ThemeConfigSubscriber` exposes full `theme.json` as the Twig parameter `themeParameters` (via `ThemeParametersResolver`) for the stylesheet link and related Twig defaults. It does **not** assign CSS custom properties — those come from the compiled theme and `views_theme_css_vars()` (`--{field-name}`). UX components do not need `themeParameters` for icons beyond `vi_icon` defaults.

CSS packs are built with `npm run build:icons` (`build.icons.mts`). Each pack lists Iconify icons as strings (class = name) or `{ icon, class }` for a custom CSS class suffix after `icon-`:

```ts
"heart",
{ icon: "star-fill", class: "star-fill-custom" }, // → .icon-star-fill-custom
```
