# Slider

In Shopping Experiences, choose **Commerce → Slider**. The `views-slider` block has a single `content` slot with the matching element. Shopware’s built-in `image-slider` retains its own configuration.

## Editing slides

A new slider starts with one blank slide. Expand it and enter a title to display it. Background images, background color, rich text description and link are optional. Choose the heading level to fit the surrounding page. **Add slide** opens a new entry. Moving entries preserves their IDs and expanded state. Removing the last one saves an empty list.

**Horizontal alignment** positions the title, description and button together on each slide. Choose **Start** (default), **Center** or **End**. The setting applies across all viewports and leaves the content vertically centered.

**Description** uses Meteor’s `MtTextEditor` and stores HTML in the existing `description` field. The canvas shows a plain-text excerpt of up to 160 characters. The storefront renders the full description through Shopware’s `sw_sanitize` filter. Titles and button labels remain plain text.

The canvas shows the first titled slide and counts all titled slides in saved order, including slides without images. It stays still and links are inactive. Each editor and canvas subscribes to its own slot dataset, batches missing media IDs and caches image URLs for that session.

| Static field | Default | Meaning |
|---|---|---|
| `aspectRatio` | Empty width and height in all three viewports | `{ mobile, tablet, desktop }` with one `{ width: number\|null, height: number\|null }` pair per viewport |
| `maxHeight` | `{ pixels: null, auto: false }` per viewport | Each viewport stores its optional pixel limit and Auto switch separately. Existing numeric and `'auto'` settings remain valid. |
| `items` | One blank entry | Slide array in display order |
| `autoplay` | `false` | Enable automatic rotation with two or more usable slides |
| `autoplayInterval` | `5000` | Positive whole milliseconds. The field is disabled when autoplay is off and keeps its value |

Each slide stores a stable `id`, a `media` object with three nullable media IDs, `backgroundColor`, `alignment` (`start`, `center` or `end`), `title`, `headingTag` (`h1` through `h6`, default `h2`), `description` and the link settings below. Only explicit values are saved.

## Viewports and images

**Mobile**, **Tablet** and **Desktop** switch the slider’s aspect ratio, maximum height and the image picker in every slide. Width and height must both be positive integers to override the ratio. An empty or incomplete pair inherits the last complete pair from a smaller viewport. The editor shows the effective fallback. For example, mobile `4 / 5` and desktop `21 / 9` leave tablet at `4 / 5` until a tablet pair is set.

**Maximum height** applies to all slides in the selected viewport and larger viewports until overridden. With Auto off, a blank field inherits the nearest smaller viewport’s setting. The editor shows the inherited value and its source.

Enable **Auto (no height limit)** to remove the limit while keeping the entered number visible in the disabled field. For example, if Tablet is set to `480` pixels, enabling Auto removes the limit on Tablet and on Desktop if it inherits from Tablet. Turning off Auto restores `480` pixels, even after saving and reopening the editor. If the field was blank, turning off Auto restores inheritance.

Shorter slides keep their natural height. If the text and buttons need more space than the limit allows, scroll vertically within the slide to reach them.

The [section layout](cms.md#section-layout-settings) breakpoints apply. A scoped `<style>` on `[data-cms-element-id]` sets `--vi-cms-slider-aspect-ratio` for mobile, then at `breakpoint.md` and `breakpoint.lg`. Only configured pairs emit declarations. The default is `16 / 9`. Text shares a grid cell with the ratio sizing layer so long copy can make the slide taller up to the configured limit. The image covers the resulting area.

Use the [image field](cms.md#image-field) to upload or select an image for the active viewport. When the preview uses another viewport’s image, a hint names the source. **Remove image** appears only for an explicit assignment and clears just that viewport.

**Background color** applies to the whole slide across all viewports. Select **Use default background** to clear it. A public image takes precedence and displays without a dark overlay. If no usable image remains, the slide uses its saved color or the default dark background. Choose images and colors with enough contrast for white text.

After public image validation, the first available image supplies the base `<img>`. An empty larger viewport keeps the preceding image.

| Stored mobile / tablet / desktop | Displayed mobile / tablet / desktop |
|---|---|
| A / — / — | A / A / A |
| — / B / C | B / B / C |
| — / — / C | C / C / C |
| A / — / C | A / A / C |
| A / B / A | A / B / A |

`ViewsTheme:Media` supplies the single image, thumbnails and translated alt text. Different images add a `<picture>` with matching `<source>` entries in descending breakpoint order so desktop wins when both queries match. If the first slide has an image, it uses `loading="eager"` and `fetchpriority="high"`. Images on later slides load lazily.

## Links and data resolution

| `linkType` | Stored field | Storefront destination |
|---|---|---|
| `none` (default) | — | No link |
| `url` | `url` | HTTP or HTTPS address, single-slash root-relative path or local fragment |
| `category` | `categoryId` | Active page or link in the sales channel’s navigation, service or footer tree |
| `product` | `productId` | Active product available for direct links in the channel, respecting closeout settings and variant availability |
| `landing_page` | `landingPageId` | Active page assigned to the channel with a CMS layout |

Search directly in the target field and select one entry. `MtEntitySelect` loads more results as you scroll and displays the translated name when available, falling back to the name. Category folders can appear in the results. The editor warns if you select a folder or if it cannot load a saved target. Changing target type clears the previous destination.

`linkStyle` defaults to `full`, which stretches the heading link over the slide. `button` renders one CTA using `buttonLabel` or the localized “Learn more” / “Mehr erfahren” fallback. `newTab` defaults to `false`. Enabling it sets `target="_blank"` and `rel="noopener noreferrer"`.

`SliderCmsElementResolver` batches media and target lookups per slot. It generates SEO destinations through the category URL generator, `ProductDetailUrlBuilder` and the `frontend.landing.page` placeholder. Category redirects follow the same checks for up to five hops. Unsafe, deleted, unavailable and cyclic destinations leave the slide unlinked.

The resolver tags public images with `MediaRoute` and requested targets with category, navigation, product and landing-page cache tags, including resolved variant parents. `CmsMediaSubscriber` protects `items.value[*].media.{mobile,tablet,desktop}` in translated slot versions, including incomplete slides.

## Storefront components

`ViewsTheme:Cms:Slider` receives `items` from `SliderStruct` plus `aspectRatio`, `maxHeight`, `autoplay`, `autoplayInterval`, `slotId`, `skipTarget` and `cva`. Its `#[PostMount]` keeps each `SliderSlide` with a nonblank title. An empty list suppresses the style, slot and block.

[Carousel](carousel.md#autoplay) displays one slide at a time with no gap. With multiple slides, the arrows sit inside the slider and the navigation dots are centered along its lower edge. The slider also supports a skip link, keyboard navigation, touch scrolling, mouse drag and rewind. With autoplay enabled, a Pause/Play icon sits beside the dots. Reduced motion stops rotation and hides the icon.

| Component | CVA slots and nested attributes | Override blocks |
|---|---|---|
| `Cms:Slider` | `root`, `carousel`, `item`, `slide` | `skip`, `carousel`, `slide` |
| `Cms:Slider:Slide` | `root`, `media`, `picture`, `image`, `scroll`, `content`, `title`, `link`, `description`, `button` | `media`, `image`, `content`, `title`, `link`, `description`, `button` |

The slide takes `slide`, `priority` (default `false`), `colorIndex` (default `null`), `sizes` (default `{ default: '100vw' }`) and `cva`. Use `slide:title:class` for heading classes or `carousel:autoplay:class` for the rotation button. The parent assigns `colorIndex` from the rendered order and scopes `--vi-cms-slider-slide-bg` to each slide with a custom background. `--vi-cms-slider-slide-description-max-w` limits the description to `640px` by default.
