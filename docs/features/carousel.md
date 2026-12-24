# Carousel

Generic horizontal carousel on native CSS scroll-snap (no slider library), plus `Product:Carousel`, which renders `Product:Box` cards. It is also the canvas track of the [Gallery](gallery.md) (`Gallery:Canvas` composes it with full-width items). The CMS **product-slider** element renders through `Product:Carousel`; PDP **cross-selling** renders through [`Cms:CrossSelling`](#cmscrossselling) (theme `Tabs` + one `Product:Carousel` per tab). All theme sliders use this component. Extend it for new presentations.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Carousel` | Owner (`data-component="ViewsTheme:Carousel"`). Region shell, scroll-snap track, prev/next. Reads the track's overflow and scroll position, sets the host `data-overflow` and the controls' `disabled` / `aria-disabled`. Tracks the snapped item index and keeps it in place on resize. `prev()` / `next()` / `goTo(index)` / `getIndex()`, `ViewsTheme:Carousel:Change`. No product or gallery knowledge |
| `Carousel:Item` | Snap cell, identity only (`Item.js` is empty). Fills its grid column, `scroll-snap-align: start`, slide a11y. Content from the default slot. Same identity-child pattern as `Gallery:Slide` |
| `Carousel:Control` | Prev/next button (`direction`). Calls the **nearest** Carousel via `closest` + `getInstanceByElement`, never global `callMethod`, so nested or sibling carousels stay independent. Root host of the shared [`Control`](#shared-control-chrome) |
| `Carousel:Dots` / `Carousel:Dot` | Labelled group of buttons targeting the track. Carousel handles clicks and updates `aria-current`. Gallery reuses the button with its own component identity. |
| `Carousel:Autoplay` | Icon-only Pause/Play button in the navigation row. The nearest Carousel owns its state, click listener and timer. |
| [`Cms:Slider`](slider.md) | One full-width banner per item, arrows and dots inside the slider, and optional autoplay with rewind. |
| `Cms:ImageSlider` | Full-width slides with independent arrow and dot positions, optional autoplay and linked images. |
| `Product:Carousel` (class-backed) | Product view-model shell. Optional title, then `Carousel` with one `Product:Box` per `Carousel:Item` |
| `Control` | Shared circular icon button chrome (no JS). See [below](#shared-control-chrome) |
| `Cms:CrossSelling` (class-backed) | CMS cross-selling element: theme `Tabs` with one `Product:Carousel` per cross-selling, on every viewport. See [below](#cmscrossselling) |

## Composition

```
Carousel (data-component owner, role=region, aria-roledescription=carousel)
├─ track  (scroll-snap scrollport, tabindex=0, id → aria-controls)
│    └─ {% block content %}  → Carousel:Item × N
├─ status (optional announcements)
├─ controls  (only when `controls` is true; hidden while data-overflow="false")
│    ├─ Carousel:Control prev  → Control
│    └─ Carousel:Control next  → Control
└─ navigation (when dots or autoplay are present)
     ├─ dots (optional `dots` block) → Carousel:Dots → Carousel:Dot × N
     └─ autoplay (optional `autoplay` block) → Carousel:Autoplay

Product:Carousel
├─ title (optional <h2>)
└─ Carousel
     └─ Carousel:Item × N
          └─ Product:Box
```

```twig
{# Generic #}
<twig:ViewsTheme:Carousel label="Recently viewed">
    {% for product in products %}
        <twig:ViewsTheme:Carousel:Item :index="loop.index0" :total="products|length">
            <twig:ViewsTheme:Product:Box :product="product" />
        </twig:ViewsTheme:Carousel:Item>
    {% endfor %}
</twig:ViewsTheme:Carousel>

{# Product shortcut #}
<twig:ViewsTheme:Product:Carousel
    :products="element.data.products"
    title="Top sellers"
    boxLayout="default"
    :slotId="element.id"
    itemWidth="280px"
/>
```

## Props

| Component | Prop | Default | Role |
|-----------|------|---------|------|
| `Carousel` | `label` | `null` | Region `aria-label` |
| `Carousel` | `controls` | `true` | Render prev/next |
| `Carousel` | `controlPlacement` | `overlay` | Full inset overlay by default. With `grid`, the composing grid places controls in a shared cell. `inside` overlays the slide row, `outside` reserves a control width on either side of the track and `none` hides arrows. `controls=false` always wins |
| `Carousel` | `slides` | `auto` | Item width, a positive integer or a responsive map of visible counts. See [Slide sizing](#slide-sizing) |
| `Carousel` | `dots`, `slideCount` | `none`, 0 | For two or more slides, `inside` places the navigation row along the bottom of the slide and `outside` places it below the track. `none` omits the dots. Override the `dots` block or `dots:*` nest |
| `Carousel` | `autoSlide`, `autoplayTimeout` | false, 5000 | Rotate and rewind at the configured interval in milliseconds |
| `Carousel` | `speed` | null | Native scroll by default. A positive duration in milliseconds animates the scroll offset with snap suspended until arrival. Zero jumps immediately |
| `Carousel` | `mouseDrag`, `autoHeight`, `announce` | false | Enable mouse dragging, size the track from the current slide using size containment on inactive slides, or announce the slide label |
| `Carousel` | `rewind` | `false` | `false`: controls are disabled at the start and end. `true`: next at the end scrolls to the start, prev at the start scrolls to the end |
| `Carousel` | `gap` | `default` | `default`: track CVA `column-gap-3 column-gap-md-4`. `none`: no gap utility, so the caller sets the gap in its own CSS (Gallery: 1px anti-bleed via `--vi-canvas-gap`) |
| `Carousel` | `id` | `vi-carousel-{random}` | Root id; the track is `{id}-track` (controls' `aria-controls`) |
| `Carousel` | `cva` | `{}` | Slots `root`, `track` (variant `gap`), `controls` and `navigation` (variant `placement`), `control`, `dots`, `autoplay`. Nests `track:*` (e.g. `track:class`, `:track:tabindex="false"`), `controls:*`, `control:*`, `navigation:*`, `dots:*`, `autoplay:*` |
| `Carousel:Item` | `index`, `total` | `null` | 0-based position and count. Both set → `aria-label` "N of M" (`viewsTheme.carousel.slideLabel`); otherwise no label |
| `Carousel:Control` | `direction`, `disabled` | `next`, `false` | SSR state; the owner keeps it in sync |
| `Product:Carousel` | `products` | `[]` | Product collection, array or iterable. `null` entries are dropped |
| `Product:Carousel` | `title` | `null` | Optional heading. Also the carousel `label`; without it the label is core `component.cms.productGallery.ariaLabel` ("Product gallery containing N items") |
| `Product:Carousel` | `boxLayout` | `default` | Passed to `Product:Box` (`standard` / empty → `default`, same as the listing) |
| `Product:Carousel` | `slotId` | `null` | ID of the enclosing CMS element. Without it, `itemWidth` still sets image sizes but emits no width rule |
| `Product:Carousel` | `itemWidth` | `null` | [Product groups tab](product-groups-tab.md) passes an integer in pixels. Product sliders and cross-selling also accept strings with `px`, `rem`, `em`, `vw` or no unit (pixels). With a valid width and a `slotId`, a scoped `<style>` block sets `--vi-carousel-item-w` on `[data-cms-element-id="{{ slotId }}"]`. Anything else (`%`, `0`, extra declarations) is ignored and the CSS fallback applies |
| `Product:Carousel` | `referrerCategoryId` | `null` | Passed through to `Product:Box` |

Each card receives `list` with the carousel title or label and its zero-based position for [product selection](analytics.md).

`Product:Carousel` nests: `title`, `carousel` (`:carousel:controls="false"`, `carousel:rewind`, …), `item`, `box` (`box:showActions`, `box:sizes`, …). CVA slots: `root`, `title`, `carousel`, `item`, `box`.

`Product:Carousel` passes `Product:Box` a `sizes` map with every breakpoint set to the item width (`itemWidth`, else `Carousel::DEFAULT_ITEM_WIDTH` = `200px`, which mirrors the CSS fallback), so the browser does not download listing-sized images. A theme that assigns a wider `--vi-carousel-item-w` in `_theme.scss` should pass `itemWidth` or `box:sizes` to match.

## Slide sizing

- Omit `slides` or use `slides="auto"` to keep `--vi-carousel-item-w` (default `200px`). The track emits no slide variables or markers.
- `slides="2"` and `:slides="2"` both fit two columns plus the gap. Use `:slides="1" gap="none"` for a full-width image slider with no space between images. A single fixed slide sets snap stop to `always`.
- `:slides="{ base: 1, md: 2, lg: 3, xxl: 'auto' }"` accepts `base`, `sm`, `md`, `lg`, `xl` and `xxl`. Missing base starts at `auto`. Missing or invalid entries inherit the last valid value. Unknown keys are ignored. Use positive integers, digit strings or `'auto'`. On `Product:Carousel`, pass the map through `:carousel:slides`.

The track merges `--vi-carousel-slides-base` and breakpoint variables into `track:style`. The base selector uses `:where()` so earlier [head rules](../configuration.md) for marked breakpoints win. Only stylesheets set the active `--vi-carousel-slides`. A reset uses `initial`, which leaves the count undefined and makes the column variable fall back to the auto width. For a count of N the grid subtracts N − 1 gaps from the track width before dividing by N.

## CSS / tokens

| Concern | Where |
|---------|-------|
| Track layout | CVA `position-relative d-grid overflow-x-auto overflow-y-hidden`. `position-relative` makes the track the containing block, so absolutely positioned content in a slide (e.g. a `visually-hidden` rating label) is clipped by the scrollport instead of widening the page. `Carousel.css`: `grid-auto-flow: column`, `grid-auto-columns: var(--vi-carousel-column, var(--vi-carousel-item-w, 200px))`, `scroll-snap-type: x mandatory`, `overscroll-behavior-x: contain`, hidden scrollbar (same as `Gallery:Canvas` track) |
| Gap | Track CVA variant `gap`: `default` → `column-gap-3 column-gap-md-4`; `none` → no utility. `--vi-carousel-gap` mirrors the default utilities (`--spacing-3`, then `--spacing-4` from `md`). With `none`, set this token on the track for a custom gap (default `0px`) |
| Height | Root `block-size: var(--vi-carousel-h, auto)`; track `block-size: var(--vi-track-h, auto)`, `grid-auto-rows: var(--vi-track-rows, auto)`, `min-block-size: 0`. A host assigns them to fill a fixed-height panel (Gallery `mode=fullscreen`: `100%` / `minmax(0, 100%)`) |
| Item width | `Carousel:Item`: `inline-size: 100%`, `scroll-snap-align: start`, `min-inline-size: 0`, `min-block-size: 0`. Set the auto width on the host or per CMS slot (`itemWidth` and `slotId`) |
| Snap stop | `Carousel:Item`: `scroll-snap-stop: var(--vi-carousel-snap-stop, normal)`. `always` = one item per swipe (Gallery) |
| Smooth scroll | `scroll-behavior: var(--vi-carousel-scroll, smooth)`; `prefers-reduced-motion: reduce` → CSS `auto`, JS `behavior: 'auto'` |
| Controls | CVA overlay (`position-absolute` inset 0, `d-flex align-items-center justify-content-between`, `pe-none`, `z-1`): start/end edge, vertically centred on the carousel. `Carousel.css` adds the inset `padding-inline: var(--vi-control-inset, var(--spacing-2))`. Chrome from `Control` |
| Product controls | `Product:Carousel` selects `grid` and creates two automatic rows with `row-gap-6`. The scroll track, each item and each box span both rows with `grid-template-rows: subgrid`. Covers center themselves in row one. All card details start in row two. The controls share row one as a sibling of the scrollport, so they stay at the viewport edges while the products scroll. |
| Mixed media | The tallest cover across the track sets the shared media row, including offscreen slides. Visible buttons also contribute their own size for very shallow media. Natural ratios, lazy loads and width changes update the row through layout. Gallery keeps its own full-height overlay. |
| Navigation | `vi-carousel__navigation` centers the wrapping dot group and autoplay button together using flex alignment. Their content determines the row height. Use `navigation:*` to customize the row and `autoplay:*` for the button. |
| No overflow | Host `data-overflow="false"` hides its own arrows and navigation row. Nested carousels remain independent. |
| RTL | Logical properties. JS works on the **logical** offset (`Math.abs(scrollLeft)`) and writes `-target` in RTL |

## JS behaviour

| API / event | Behaviour |
|-------------|-----------|
| `next()` | Scrolls to the start of the first item that is **not fully visible**, so a partly visible item is never skipped (a plain `+clientWidth` step can snap past it). Clamped to the end |
| `prev()` | Moves back one viewport to an item edge. Fixed pages include the separating gap in both directions. Clamped to the start |
| Ends | Without `rewind`: no-op and the control is disabled. With `rewind`: next at the end → start, prev at the start → end |
| `goTo(index, { behavior })` | Scrolls **only the track** (`scrollTo`, no page jump) to item N's start, clamped to the end. `behavior`: `smooth` (default; `auto` under reduced motion) or `instant`. Sets the index and never emits. While hidden (`clientWidth` 0) it only stores the index; the resize re-pin scrolls once shown |
| `getIndex()` | Current item index: last `goTo`, or the snapped item after a user scroll |
| Item edges | Layout offsets (`offsetLeft` / `offsetWidth`; the `position-relative` track is the items' offsetParent), so the math is right mid-scroll and under transforms. RTL: `clientWidth - offsetLeft - width` |
| Programmatic gate | `goTo` sets it; `scrollend` releases it (timeout `450ms` fallback for smooth, two frames for instant). A user swipe that interrupts a smooth `goTo` still settles on `scrollend` |
| Settle | On `scrollend` (or `80ms` after the last `scroll` where `scrollend` is unsupported), outside the gate: the item whose start is nearest the logical offset (`nearestIndex`). New index → emit `ViewsTheme:Carousel:Change` `{ el, index }`. Prev/next paging is a user action and emits too. A selected dot stays active when several items share the final scroll position |
| Resize | `ResizeObserver` watches the track and first item. When either width changes, Carousel re-pins the current index with `behavior: 'instant'` after `50ms`. `goTo` records both widths, so a fresh `goTo` is not re-pinned |
| State sync | On `scroll` (rAF-throttled), `scrollend` and `ResizeObserver(track)`: host `data-overflow`, controls `disabled` + `aria-disabled`. A track with `clientWidth` 0 (hidden tab pane) keeps its state; the observer re-syncs when it is shown |
| Discovery | Only items, controls, dots and autoplay buttons whose nearest `ViewsTheme:Carousel` is this host. Track = parent of the first item (same as `Gallery:Canvas`) |
| Lifecycle | `destroy()` removes listeners, cancels frames and timers and disconnects the observer. Works when mounted later (XHR, tab panes) |
| Events | `ViewsTheme:Carousel:Change` `{ el, index }` (bus). Listeners filter by `el` (Gallery: nearest owner only) |

Scroll math lives in `@views-theme/modules/shared/scroll.js` (`scrollEdges`, `pageTarget`, `nearestIndex`; pure, unit-tested in `tests/js/modules/shared/scroll.test.mjs`). `Scroll:Area` uses `scrollEdges` for its horizontal edges too.

## Accessibility

- Root: `role="region"`, `aria-roledescription="carousel"`, `aria-label` from `label`.
- Items: `role="group"`, `aria-roledescription="slide"`, `aria-label` "N of M".
- Track: `tabindex="0"` for native scrolling. Fixed and responsive counts enable Left, Right, Home and End while the track has focus. Default auto tracks keep native scrolling. Gallery keeps its own keyboard handler. Tabbing to a link in an off-screen card scrolls it into view.
- Controls: `aria-controls` → track id; labels `general.previous` / `general.next` (same as Gallery); `disabled` + `aria-disabled` at the ends; hidden (`display: none`, out of the tab order) without overflow.
- The CMS bridge renders [`Skip:Target`](#skiptarget) ("Skip product gallery") and its `content-after-target-{blockId}` anchor.
- Touch swipes stay native. Mouse dragging suppresses link clicks after the drag threshold. Dot clicks update the index and emit the same change event as settled swipes.

### Autoplay

With `autoSlide` enabled, the `autoplay` block places a transparent, borderless Pause/Play button immediately after the labelled dot group. The icon follows the dots inside or outside the slide. Without dots, it sits alone in a centered row below the track. Arrow placement is independent.

A known single slide omits the button. When the count is unknown, the button stays hidden until the owner finds multiple items and measures overflow. Reduced motion or loss of overflow hides and disables the button and stops rotation. An empty navigation row takes up no space.

Pause settles a transition on the current slide. The choice persists until Play, including across visibility and motion preference changes. Play enables rotation once the pointer and focus leave the carousel. Pressing, hovering, focusing, hiding the page or scrolling the carousel offscreen suspends the timer temporarily. With `announce`, the status region uses `aria-live="polite"` while rotation is stopped and `off` during rotation.

The native button targets the track via `aria-controls` and shows an outline on keyboard focus. Its `aria-label` and `title` describe the next action using `viewsTheme.carousel.pause` or `viewsTheme.carousel.play`. Because the action label changes, the button omits `aria-pressed`. The `data-paused` attribute switches between the `pauseIcon` and `playIcon` slots.

## Shared control chrome

`Control` (`components/Control.{html.twig,cva.twig,css}`) is the circular icon button: props `rounded` (defaults to true, CMS images pass `control:rounded=false` for square arrows), `icon` (`vi_icon` name) and `label` (`aria-label` + `title`), `{% block content %}` for the icon. It has no `data-component`; interactive controls wrap it as their root host and add their own.

| Wrapper | Root class | Notes |
|---------|------------|-------|
| `Carousel:Control` | `vi-carousel-control` | |
| `Gallery:Control` | `vi-gallery-control` | Canvas hover gate keys off this class |
| `Gallery:Action:Fullscreen` | `vi-gallery-action-fullscreen` | |
| `Gallery:Fullscreen:Close` | `vi-gallery-fullscreen-close` | `Close.css` positions it |

Wrappers forward the icon with `{% vi_block icon %}`, so `<twig:block name="icon">` on the wrapper still replaces it.

| Token | Fallback |
|-------|----------|
| `--vi-control-size` | `40px` |
| `--vi-control-bg` | `var(--white)` |
| `--vi-control-color` | `currentColor` |
| `--vi-control-shadow` | `0 1px 4px rgba(0, 0, 0, 0.12)` |
| `--vi-control-disabled-opacity` | `0.4` (`:disabled` / `[aria-disabled='true']`) |
| `--vi-control-inset` | Host-owned position: Carousel `var(--spacing-2)`; Gallery canvas and fullscreen close `8px` |

## CMS bridge

| File | Role |
|------|------|
| `storefront/element/cms-element-product-slider.html.twig` | Overrides `element_product_slider`. `element.data.products.elements` → `products`, `sliderConfig.title` → `title`, `sliderConfig.boxLayout` → `boxLayout`, `sliderConfig.elMinWidth` → `itemWidth`, `element.id` → `slotId`, `navigationArrows == 'none'` → `:carousel:controls="false"`. `element_product_slider_skip_slider` renders [`Skip:Target`](#skiptarget); `element_product_slider_target_after_slider` is the anchor. New block `element_product_slider_carousel` wraps the component |
| `storefront/element/cms-element-cross-selling.html.twig` | Overrides `cms_element_cross_selling_tabs_inner` → [`Cms:CrossSelling`](#cmscrossselling). No longer includes the product-slider element |
| `cms-block-product-slider`, `cms-block-product-three-column`, `cms-block-cross-selling` | Already bridged to `Cms:Element`; they render the element above |

Core **product** slider config that is **ignored**: `rotate`, `autoplayTimeout`, `speed`, `border`, `verticalAlign`, `displayMode`, and the inside/outside arrow placement (arrows are always overlaid). Core inner Twig blocks (`element_product_slider_slider`, `_title`, `_inner`, `_element`, `_inner_item`, `_controls*`) no longer exist.

## Cms:CrossSelling

PDP cross-selling, modelled on `Cms:DescriptionReviews`: the theme owns the tabs, so tabs **and** their content show on every viewport. Core Bootstrap tabs (`data-bs-toggle`), the mobile offcanvas tabs (`data-cross-selling`, which hid the tab content below `lg`) and the per-pane product-slider include are gone.

```
Cms:CrossSelling (class-backed; no JS)
├─ Skip:Target          (when skipTarget)
├─ Tabs                 (owner JS: ARIA + keyboard)
│    ├─ Tabs:Tab × N    (cross-selling name)
│    └─ Tabs:Panel × N
│         └─ Product:Carousel  (no title; carousel label = cross-selling name)
└─ #content-after-target-{skipTarget}
```

| Prop | Default | Role |
|------|---------|------|
| `crossSellings` | `null` | `element.data.crossSellings` (`CrossSellingElementCollection` or iterable of `CrossSellingElement`) |
| `boxLayout` | `default` | Element config `boxLayout`, forwarded to `Product:Carousel` |
| `itemWidth` | `null` | Element config `elMinWidth`, forwarded to `Product:Carousel` for image sizes. Cross-selling passes no `slotId`, so CSS controls the item width |
| `skipTarget` | `null` | CMS block id: [`Skip:Target`](#skiptarget) ("Skip product gallery") before the tabs + `content-after-target-{id}` anchor after them |

View-model (`CrossSelling.php`): `tabs` is a list of `Struct\CrossSellingTab` (`id`, `name`, `products`, `tabId` `cross-selling-tab-{id}`, `panelId` `cross-selling-tab-{id}-pane`) for every **active** cross-selling with `total > 0`, in element order. The first tab is active (`activeTabId`). `visible` is `false` when there is no tab: the template then renders nothing, so `Cms:Element` / `Cms:Block` drop the empty block (skip link included).

Nests / CVA: `tabs` (`tabs:param`, `tabs:label`, …) and `carousel` (any `Product:Carousel` prop or nest, e.g. `carousel:box:showActions`). CVA slots `root`, `tabs`, `panel`, `carousel`. Override blocks `skip` and `tabs`.

A carousel in a hidden panel keeps its last state; its `ResizeObserver` re-syncs the controls when the panel is shown. Core element config ignored: `displayMode`.

## Skip:Target

Skip link for a CMS block. Replaces `storefront/component/skip-target.html.twig`. The caller keeps the focus target `<div id="content-after-target-{id}">`.

```twig
<twig:ViewsTheme:Skip:Target
    targetId="{{ blockId }}"
    snippet="component.cms.productGallery.skipProductGallery"
/>
```

| Prop | Default | Notes |
|------|---------|--------|
| `targetId` | — | `href="#content-after-target-{targetId}"` |
| `snippet` | `general.skipThisElement` | Translated with `\|trans\|sw_sanitize`. Callers pass `component.cms.productGallery.skipProductGallery` |
| `cva` | `{}` | Slot `root` |

The anchor classes are `skip-target visually-hidden-focusable overflow-hidden`, plus the positioning the Storefront skin gives `.skip-target` (`position-absolute`, `d-inline-block`, `top-0`, `start-0`, `z-1`, `bg-body`). The theme does not load that skin.

Callers: `Cms:Slider`, `Cms:ImageSlider`, the product-slider bridge, `Cms:CrossSelling`, `Cms:CategoriesOverview`, `Cms:ProductGroupsTab`.

## Key source files

| Area | Path |
|------|------|
| Owner | `src/Resources/views/components/Carousel.{html.twig,cva.twig,css,js}` |
| Item / controls | `src/Resources/views/components/Carousel/{Item,Control,Autoplay,Dot,Dots}.*` |
| Shared chrome | `src/Resources/views/components/Control.{html.twig,cva.twig,css}` |
| Product shell | `src/Resources/views/components/Product/Carousel.{php,html.twig,cva.twig,css}` |
| Scroll math | `src/Resources/app/storefront/src/modules/shared/scroll.js` |
| CMS bridges | `src/Resources/views/storefront/element/cms-element-product-slider.html.twig`, `…/cms-element-cross-selling.html.twig` |
| Cross-selling shell | `src/Resources/views/components/Cms/CrossSelling.{php,html.twig,cva.twig}`, `src/Struct/CrossSellingTab.php` |
| Tests | `tests/Unit/Resources/views/components/MediaLayoutTest.php`, `tests/Unit/Resources/views/components/Product/CarouselTest.php`, `tests/Unit/Resources/views/components/Cms/CrossSellingTest.php`, `tests/js/modules/shared/scroll.test.mjs`, `tests/js/components/carousel.test.mjs` |

## Out of scope

- Infinite loop with cloned slides
- Edge fades with `Scroll:Area` as the scrollport

## Related

- [Gallery](gallery.md): shared control chrome; `Gallery:Canvas` composes `Carousel` as its track
- [Product box](product-box.md)
- [Tabs](tabs.md)
- [Product reviews](review.md): `Cms:DescriptionReviews`, the same CMS-shell pattern
- [Product groups tab](product-groups-tab.md): `Cms:ProductGroupsTab`, ViewsTheme-exclusive CMS element composing `Tabs` + `Product:Carousel`
- [CMS layout](cms.md)
- [JavaScript](../conventions/javascript.md)
