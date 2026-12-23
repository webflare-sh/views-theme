# CMS layout (sections and blocks)

Theme-owned CMS page layout. Core renders sections and blocks with Bootstrap flexbox (`.row` + `.col-*`). The theme renders the same hierarchy with **CSS grid only**: every layout level is a [`Grid`](grid.md), and every cell spans tracks with `.g-col-*`. No `.row`, no `.col-*`.

## Hierarchy

```text
page/content/detail.html.twig             → Cms:Sections      Grid, one column
  └─ Cms:Section                          section chrome (bg, visibility, pos/type/css classes)
       └─ section/cms-section-default     → Cms:Section:Default   Grid, one column, sizing class
       └─ section/cms-section-sidebar     → Cms:Section:Sidebar   Grid, 1 → 12 tracks from lg
            └─ section/cms-section-block-container → Cms:Block     block chrome (bg, margins, visibility) + Grid
                 └─ block/cms-block-{type}                         Cms:Element × N
                      └─ element/cms-element-{type}                theme bridge → UX component
```

## Components

| Component | Role |
|-----------|------|
| `Cms:Sections` | Page-level stack. `Grid` `columns="1"` + `.cms-sections` |
| `Cms:Section` | One section's wrapper. Props `section`. Emits `.cms-section pos-{position} cms-section-{type} {cssClass}`, `bg-image` / `bg-color`, `hidden-mobile\|tablet\|desktop`, background color in a `<style>` block scoped to `[data-cms-section-id]`, background media as `img.cms-section-background.media-mode--{mode}` via `sw_thumbnails` (like core and `Cms:Block`). Body = `content` block |
| `Cms:Section:Default` | `Grid` `columns="1"`. `sizing` (`container` \| `boxed` \| `full-width`, from `section.sizingMode`) |
| `Cms:Section:Sidebar` | `Grid` `columns="1-lg:12"`, `gap="lg"`. Blocks `sidebar` (`g-col-lg-4 g-col-xl-3`) and `main` (`g-col-lg-8 g-col-xl-9`). `mobileBehavior` `wrap` (default) \| `hidden` (`d-none d-lg-block` on the sidebar) |
| `Cms:Block` | One block's chrome (`.cms-block cms-block-{type} pos-{position}`, background color / media, margins as padding on the direct `.vi-cms-block__container` child, visibility) around a `Grid` (`gap="lg"`). `columns` is `1-md:12`; in a sidebar section it is `1-md:12-lg:1` so cells stack beside the narrow column |
| `Cms:Element` | One grid item for a slot's element. Props `block`, `slotName`, `span`, `includeVars`. With `slotName` it sets `data-cms-element-id` and renders the [element bridge](#element-dispatch) as the default `content` (**never self-close it**, see [below](#never-self-close-cmselement-critical)); without `slotName` it is a plain column wrapper whose body the caller fills (blocks that stack several elements). Owns the `span` classes (+ `g-col-lg-1` in a sidebar section). **Renders nothing when its content is blank** |

No PHP / JS / `data-component`. Anonymous UX + `vi_cva`.

## Spans

Block grids have 12 tracks from `md`, one track below. Columns span with `span`:

| `span` | Classes | Used by |
|--------|---------|---------|
| `md:12` | `g-col-md-12` | single-slot blocks (text, image, listing, …) |
| `md:6` | `g-col-md-6` | two-column blocks |
| `md:4` | `g-col-md-4` | three-column blocks |
| `md:3` | `g-col-md-3` | `image-four-column` |
| `md:8` / `md:4` | | `text-teaser-section` |
| `md:9` / `md:3` | | `product-heading` (name / manufacturer logo) |
| `md:12-lg:7` / `md:12-lg:5` | `g-col-md-12 g-col-lg-7`, `g-col-md-12 g-col-lg-5` | `gallery-buybox` |

A span must always carry the `md` step: a `g-col-lg-*` alone would leave the 12-track `md` grid with one-track cells. Below `md` there is one track, so cells need no span and stack. Never use `g-col-12` below `md`.

In a sidebar section the column also gets `g-col-lg-1` (the block grid drops to one track at `lg`). Do not give a `lg` span to a block that can sit in a sidebar.

`image-three-cover` is edge to edge: `Cms:Block` passes `gap: false` for that block type.

## Usage

Block templates stay thin. Override the block's outer Twig block and emit Elements:

```twig
{# storefront/block/cms-block-text-two-column.html.twig #}
{% sw_extends '@Storefront/storefront/block/cms-block-text-two-column.html.twig' %}

{% block block_text_two_column %}
    <twig:ViewsTheme:Cms:Element :block="block" slotName="left" span="md:6"></twig:ViewsTheme:Cms:Element>
    <twig:ViewsTheme:Cms:Element :block="block" slotName="right" span="md:6"></twig:ViewsTheme:Cms:Element>
{% endblock %}
```

Nested columns (several elements in one column) use a body-bearing `Cms:Element` (no `slotName`) around the elements:

```twig
<twig:ViewsTheme:Cms:Element :block="block" span="md:6">
    <twig:ViewsTheme:Cms:Element :block="block" slotName="left-top" class="left-top"></twig:ViewsTheme:Cms:Element>
    <twig:ViewsTheme:Cms:Element :block="block" slotName="left-bottom" class="left-bottom"></twig:ViewsTheme:Cms:Element>
</twig:ViewsTheme:Cms:Element>
```

### Never self-close `Cms:Element` (critical)

Always write `<twig:ViewsTheme:Cms:Element …></twig:ViewsTheme:Cms:Element>`, never `<twig:ViewsTheme:Cms:Element … />`.

Element bridges need the full page render context including `cmsPage` (`sidebar-filter` finds the listing and `buy-box` the page type), `page` (`image-gallery` fallback title, contact / revocation forms), `section` (`product-listing`, `wishlist-listing`), `landingPage`, plus whatever plugin elements expect. UX compiles the two tag forms differently:

| Form | Compiles to | Element template sees |
|------|-------------|-----------------------|
| `<twig:X …></twig:X>` | `{% component %}` (embedded) | Caller context + props (declared props with defaults still win) |
| `<twig:X … />` | `{{ component() }}` | Props + Twig globals only. `cmsPage` / `page` / `section` are undefined |

With the self-closing form `sidebar-filter` gets no listing, renders blank, and `Cms:Element` / `Cms:Block` then drop the whole block: filters vanish without an error. Globals (`context`, `activeRoute`, `shopware`) are available either way.

`includeVars` forwards extra variables to the element include (`gallery-buybox`: `{ startIndexThumbnails: 1, startIndexSlider: 1 }`).

The product listing bridge passes the page breadcrumb through `Cms:ProductListing` for [category attribution](product-listing.md) across results updates.

## Element dispatch

`Cms:Element` uses `sw_include` with `@Storefront/storefront/element/cms-element-{type}.html.twig` for every slot type. Shopware checks child theme overrides, ViewsTheme bridges and plugin or app templates in inheritance order. Naming `@ViewsTheme` explicitly would skip the theme bridge. The include forwards `includeVars` and uses `ignore missing` so a missing template leaves no empty column.

| Element | Rendering |
|---|---|
| `text`, `html` | `Cms:Text` and `Cms:Html` render the resolver's rich content. `Cms:Aligned` shares vertical alignment between text, names and product boxes. |
| `category-name`, `product-name` | `Cms:CategoryName` and `Cms:ProductName` use a heading for mapped content and preserve static markup. Product names respect the JSON-LD feature flag. |
| `category-navigation` | `Cms:CategoryNavigation` expands the active branch recursively. Folders render as labels and the current link carries `aria-current`. |
| `image`, `manufacturer-logo` | `Cms:Image` owns responsive thumbnails, decorative images, priority and links. `Cms:ManufacturerLogo` supplies the brand or configured media and falls back to the brand name. |
| `video` | `Cms:Video` uses Shopware's `CmsVideo` playback hook. Cover selection suppresses autoplay. `Cms:MediaFrame` shares sizing and alignment with images and logos. Cover heights use the scoped `--vi-frame-min-h` pixel value. Image and video CVA variants apply the matching fit and stretch utilities. |
| `image-slider` | `Cms:ImageSlider` wraps a full-width [Carousel](carousel.md#slide-sizing) (`:slides="1" gap="none"`, keyboard navigation on focus) with `Skip:Target` and its destination. The `carousel` and `item` nests expose the track and slides. Standard mode follows the active image height, cover uses scoped `--vi-slider-min-h`, contain aligns the images and stretch uses full width. Arrow and dot positions are independent. Outside arrows reserve 44px per side by default. Outside dots wrap below the slide and inside dots sit 8px above its bottom edge. Links, accessible names, decorative images, loading priority, autoplay interval and speed come from the element. |
| `youtube-video`, `vimeo-video` | `Cms:YouTubeVideo` and `Cms:VimeoVideo` build provider URLs. With confirmation enabled, `Cms:EmbeddedVideo` emits a placeholder for `CmsGdprVideoElement`. The plugin checks the provider cookie and listens for the [cookie manager](cookie.md) event `CookieConfiguration_Update` before inserting the iframe. |
| `product-box`, `product-listing`, `wishlist-listing` | `Cms:ProductBox` mounts [Product:Box](product-box.md). `Cms:ProductListing` and `Cms:WishlistListing` delegate grids, actions and empty states to [Product:Listing](product-listing.md) and [Wishlist:Listing](wishlist.md). Product boxes and listings emit `data-product-display-mode` only for a non-empty display mode. The wishlist pagelet supplies `searchResult` directly. |
| `form` | [Cms:Form](#form-elements) receives the page, submitted data and validation errors from its bridge. |

## Storefront bridges

The page, all section, and all 40 core block templates are overridden under `views/storefront/` (the theme renders the whole CMS tree). They are thin: they mount the components above and `sw_include` the next level.

| Template | Mounts |
|----------|--------|
| `page/content/detail.html.twig` | `Cms:Sections` + `Cms:Section` per section (`page_content_sections_inner`) |
| `section/cms-section-default.html.twig` | `Cms:Section:Default` |
| `section/cms-section-sidebar.html.twig` | `Cms:Section:Sidebar` |
| `section/cms-section-block-container.html.twig` | `Cms:Block` |
| `block/cms-block-*.html.twig` | `Cms:Element` per slot (a body-bearing one around stacked elements). `product-three-column` keeps the product-element gate. `app-renderer` replaces the core template (it has no Twig block) |
| `element/cms-element-product-slider.html.twig` | `Product:Carousel`. See [Carousel](carousel.md#cms-bridge) |
| `element/cms-element-cross-selling.html.twig` | `Cms:CrossSelling` (theme `Tabs` + `Product:Carousel`). See [Carousel](carousel.md#cmscrossselling) |
| `element/cms-element-views-product-groups-tab.html.twig` | `Cms:ProductGroupsTab` (ViewsTheme-exclusive Meteor App element, rendered via `cms-block-app-renderer`: theme `Tabs` + `Product:Carousel` + optional category CTA). See [Product groups tab](product-groups-tab.md) |
| `element/cms-element-buy-box.html.twig` | `Cms:BuyBox` (theme option "Show product header", variant switch in place). See [Buy container](buy-container.md#cms-buy-box-option) |
| `element/cms-element-views-categories-overview.html.twig` | `Cms:CategoriesOverview` (ViewsTheme-exclusive Meteor App element, rendered via `cms-block-app-renderer`: linked category cards with image/placeholder in a responsive `Grid`). See [Categories overview](categories-overview.md) |
| `block/cms-block-views-slider.html.twig` | `Cms:Element` for the single `content` slot (`md:12`) |
| `element/cms-element-views-slider.html.twig` | [Slider](slider.md) uses the [section breakpoints](#section-layout-settings) for aspect ratios, optional maximum heights and responsive images. Each titled slide displays with an optional image or solid background. The slot and block disappear when no slide has a title. |
| `block/cms-block-views-feature-items.html.twig` | `Cms:Element` for the single `content` slot (`md:12`) |
| `element/cms-element-views-feature-items.html.twig` | [Feature items](feature-items.md) renders an optional heading and a responsive list of images, headings and rich text. Empty items and empty lists disappear. |
| `block/cms-block-views-newsletter.html.twig` | `Cms:Element` for the single `content` slot (`md:12`) |
| `element/cms-element-views-newsletter.html.twig` | `Cms:Newsletter` places neutral copy above the form below `lg` and beside it from `lg`. Only the `Newsletter:Form` panel receives a photo, slot-scoped color or theme primary. Without copy the full-width panel centers the form. See [Newsletter registration](newsletter.md#newsletter-registration-block) |

Block templates `sw_extends` their core template and override the **outer** Twig block only. The inner `block_*_left` / `*_inner` Twig blocks of core are not kept: a `{% block %}` cannot sit inside a `<twig:…>` tag.

## Image field

[Slider](slider.md#viewports-and-images), [Feature items](feature-items.md#editing-the-list) and [Newsletter registration](newsletter.md#newsletter-registration-block) share `cms/shared/MediaField.vue`. The field shows a thumbnail, filename and image dimensions. Its panel uses the same background as Meteor text inputs in light and dark mode.

- **Upload image** opens Shopware’s Upload tab. Choose a file or drop it into the dialog, then confirm the selection. Shopware handles the upload in the `cms_page` context.
- **Media library** opens the library tab to browse existing media. Both actions can replace an image. Cancelling or choosing an invalid image keeps the current assignment.
- **Remove image** clears the assignment and leaves the file in the media library.

The field accepts one public, non-spatial image with a URL. Only the media UUID or `null` goes into the slot configuration. Unavailable images keep their saved ID until the editor replaces or removes them.

## Section layout settings

Admin: section settings in the CMS editor have a collapsible **Layout** group (`extension/sw-cms/sidebar`, override of `sw-cms-sidebar`) with four options:

- **Gap (px)**, **Padding X (px)**, and **Padding Y (px)**, stored per viewport (mobile, tablet, desktop). Each field shows only the viewport of the device selected in the editor toolbar (`currentDeviceView`: `mobile` → mobile, `tablet-landscape` → tablet, `desktop` and list view → desktop). An empty field shows the inherited value (the nearest smaller viewport that has one) as its placeholder. Integers `>= 0`; an empty field inherits the next smaller viewport.
- **Theme**, a semantic color select with values `default` (default), `light`, `dark`, `primary`, and `secondary`.

The admin editor preview does not render these settings.

| Piece | Detail |
|-------|--------|
| Storage | `cms_section.customFields.viewsTheme.layout.{gap,paddingX,paddingY} = { mobile, tablet, desktop }` and `cms_section.customFields.viewsTheme.layout.theme` (no migration; `cms_section` has `customFields`) |
| Viewports | mobile `< md`, tablet `md` to `< lg`, desktop `>= lg`; widths from `theme_config('breakpoint.md')` / `('breakpoint.lg')` ([Theme breakpoints](../conventions/css-classes.md#theme-breakpoints)) |
| Storefront (spacing) | `Cms:Section` adds `data-cms-section-id` and, only when a color, gap or padding value is set, a scoped `<style>`: base rule for mobile, then `min-width` rules for tablet / desktop. Mobile-first, so the cascade does the inheritance |
| Storefront (theme) | `Cms:Section` applies the CVA `theme` variant class `vi-section-theme-{default\|light\|dark\|primary\|secondary}` (not Bootstrap `bg-*`). `Cms/Section.css` initializes `background-color: var(--vi-section-color, var(--vi-cms-section-bg, transparent))` on `.vi-cms-section` and each `&.vi-section-theme-*` assigns `--vi-cms-section-bg` to the matching CSS color variable (`--body-bg`, `--light`, `--dark`, `--primary`, `--secondary`) |
| Tokens | `--vi-cms-section-gap` (`Cms:Section:Default` fallback `0`, `Cms:Section:Sidebar` fallback `24px`; both Grids use `gap="custom"`), `--vi-cms-section-px` / `--vi-cms-section-py` (`padding-inline` / `padding-block` on `.vi-cms-section`, fallback `0`), and `--vi-cms-section-bg` on `.vi-cms-section` |

Spacing values are sanitised in `Section.html.twig` (numeric only, clamped to `>= 0`, emitted as `px`). The shop CSP must allow these `<style>` blocks.

The section color (`--vi-section-color`) shares the mobile rule and takes precedence over the theme background. `Cms:Block` emits a `<style>` block scoped to `[data-cms-block-id]` for its background (`--vi-block-bg`) and applies the four margins as padding (`--vi-block-padding`) only on the direct `.vi-cms-block__container` child. The fallback in `cms-block-app-renderer.html.twig` mounts `Cms:AppGrid`. Its CVA adds `d-grid` for valid layouts and its scoped style assigns `--vi-app-grid` on `[data-cms-app-block-id]`. Each rule requires a valid ID and a value allowed for that property.

## Empty content

A block with no output is not rendered at all: `Cms:Block` renders its body first and emits nothing (no wrapper, background, padding or grid) when it is blank after `|trim`. The same rule applies one level down: `Cms:Element` emits nothing when its content is blank (e.g. `cross-selling` without cross-sellings, `sidebar-filter` without filters). A block therefore disappears when all of its elements are empty. Elements that render a visible-but-empty wrapper still count as content.

## Core class names

The theme keeps the semantic hooks that core SCSS and plugins rely on: `cms-sections`, `cms-section`, `cms-section-{type}`, `cms-section-default`, `cms-section-sidebar` (+ `-sidebar-content`, `-main-content`, `-mobile-{wrap|hidden}`), `cms-block`, `cms-block-{type}`, `cms-block-container`, `cms-block-container-row`, `boxed`, `full-width`, `bg-image`, `bg-color`, `hidden-*`, `product-detail-media`, `product-detail-buy`. Gone: `row`, `cms-row`, `col-*`, `has--sidebar`.

## Form elements

Settings in `element.config.type.value` select the fields inside `Cms:Form`. The shell owns the configured title, `Form:Handler`, required-fields note and submit button. It exposes the `fields` block and the `form`, `captcha`, `privacy` and `submit` nests. Each slot has its own control and captcha IDs.

| Fields | POST route | Behavior |
|---|---|---|
| `Cms:Form:Contact` | `frontend.form.contact.send` | Salutations come from the slot. Name and phone requirements follow the shop settings. Subject and comment are required. |
| `Cms:Form:Newsletter` | `frontend.form.newsletter.register.handle` | Switching `option` to `unsubscribe` changes the submit label and hides and disables the optional personal fieldset. No slot context is sent. |
| `Cms:Form:RevocationRequest` | `frontend.form.revocation.request` | Contract number is required. Comment is optional. The revocation privacy notice has no checkbox. |

Contact and revocation send `slotId` and the page's `navigationId` and `entityName` together, falling back to `shopware.navigation.id` alone for navigation. Shopware resolves `mailReceiver` and `confirmationText` server-side from that context. The success response includes the configured message or the translated default.

[Form controls](form-input.md) use native constraints and field violation paths. The shared [AJAX and captcha flow](newsletter.md#captcha) renders the controller's messages with `Newsletter:Form:Messages`. A success-only response resets the fields and replaces just this form with the confirmation. Violations, rate limits and mixed success/info responses keep the form filled. An empty list reloads the page.

## Limitations

- **Plugin / app blocks** that still emit `<div class="col-md-N">` inside the block row are not laid out as columns. Port them to `Cms:Element`.
- Core `_cms-block.scss` rules keyed on `.row` / `[class^='col-']` (e.g. `.cms-block-image-three-cover`) now match nothing and are harmless.
- `product-heading` is a 9 / 3 split. Core sized the manufacturer logo with `col-md-auto`.
- Gutters: `gap-6` replaces core's 40px column gutter, and its row spacing replaces the `margin-bottom` rules of `_cms-block.scss` for stacked columns.

## Related

- [Grid](grid.md)
- [Product reviews](review.md) (`Cms:DescriptionReviews`)
- [Gallery](gallery.md)

## Files

`components/Cms/{Sections,Section,Block,Element}.{html.twig,cva.twig}` · `components/Cms/Section.css` · `administration/src/extension/sw-cms/sidebar/*` · `theme.json` (`sw-breakpoint-*`) · `components/Cms/Section/{Default,Sidebar}.*` · `storefront/page/content/detail.html.twig` · `storefront/section/*` · `storefront/block/*`
