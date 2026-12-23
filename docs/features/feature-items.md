# Feature items

In Shopping Experiences, add **Feature items** from the **Commerce** category. The `views-feature-items` block has one `content` slot with the matching element. It displays an optional heading above a responsive list. Each item can contain an image, a title, a description or any combination of the three.

## Editing the list

A new element starts with three blank items. Open an item to edit it. The editor uses the title or a localized item number for the collapsible heading. **Add item** opens the new entry immediately. Moving an item preserves its expanded state. Removing the last entry saves an empty list.

| Static field | Default | Stored value |
|---|---|---|
| `title` | Empty string | Optional section heading |
| `elMinWidth` | `null` | Minimum grid track width in whole pixels. Leave empty to use the CSS default of `220px` |
| `items` | Three blank entries | Ordered array of `{ id, title, description, mediaId }` |

An item's `id` identifies the entry across edits. Array position determines display order. The image picker stores only a media UUID or `null`. It shares selection, replacement, removal and validation with [Newsletter registration](newsletter.md#newsletter-registration-block). The move and remove controls are shared with [Product groups tab](product-groups-tab.md).

The editor and canvas use a separate dataset per CMS element ID. Each mounted view batches missing image IDs into a single media search and caches results by ID. The canvas shows plain-text excerpts of up to 160 characters, like the [Slider](slider.md#editing-slides). The picker and blank starter list use a three-item wireframe. Placeholders and item numbers appear only in the editor.

## Storefront behavior

`FeatureItemsCmsElementResolver` collects distinct valid media UUIDs from the static `items` field in one `Criteria` object per slot. Without valid IDs it skips collection. Enrichment uses the result to create a `FeatureItemsStruct` with an ordered list of `FeatureItem` objects. Repeated references share the image and add only one `MediaRoute` cache tag per distinct resolved image.

Missing, private, spatial, non-image and URL-less media leave the remaining text visible. In `#[PostMount]`, `FeatureItems` keeps entries in order when they have a trimmed title, a nonblank image URL or visible description text. It strips tags and decodes entities for the text check, so `<p>&nbsp;<br></p>` and `&#160;` count as blank. The original HTML of a visible description passes to the item for sanitization. With no items left, the list renders nothing, including the heading and scoped style. [CMS layout](cms.md) then suppresses the empty slot and block.

During unused-media cleanup, `CmsMediaSubscriber` reads translated slot configs with matching slot IDs and version IDs. It checks `views-feature-items` at `items.value[*].mediaId`, `views-newsletter` at `media.value` and [Slider](slider.md) at `items.value[*].media.{mobile,tablet,desktop}`. PHP extracts references and intersects them with the current cleanup candidates. MySQL and MariaDB use the same query.

## Component API

| `ViewsTheme:Cms:FeatureItems` prop | Default | Purpose |
|---|---|---|
| `title` | `null` | Optional `h2` above the list. Item titles use `h3` |
| `items` | `[]` | Ordered list from `element.data.items` |
| `itemWidth` | `null` | Positive integer in pixels. Legacy widths are truncated to whole pixels, so `"300"`, `"300px"` and `"300.5px"` all render as `300px` |
| `slotId` | `null` | Scope for the width override, limited to letters, digits, underscores and hyphens |
| `cva` | `{}` | Class overrides for `root`, `title`, `items` and `item` |

The `title`, `items` and `item` slots accept nested attributes. The `items` slot is a [Grid](grid.md) with `columns="custom"`, `gap="md"` and `role="list"`. Tracks use `auto-fit` and shrink to the available width in a narrow sidebar. With a valid width and slot ID, a scoped style assigns `--vi-feature-items-item-w` on `[data-cms-element-id="…"]`. Otherwise the CSS fallback is `220px`. Items use natural content heights.

| `ViewsTheme:Cms:FeatureItems:Item` prop | Default | Purpose |
|---|---|---|
| `title` | `''` | Escaped text in an optional `h3` |
| `description` | `''` | Optional rich text rendered with the default `sw_sanitize` filter |
| `media` | `null` | Resolved image passed to `ViewsTheme:Media` |
| `sizes` | `null` | Optional thumbnail sizes map. Uses the image component's default when omitted |
| `cva` | `{}` | Class overrides for `root`, `media`, `title` and `description` |

The anonymous item component renders a `role="listitem"` root. Its `media`, `title` and `description` slots accept nested attributes. From the list, use `item:title:class` for item headings or `item:media:loading` for images.

`ViewsTheme:Media` takes a resolved image as `media`, an optional `sizes` map (default `{ default: '100vw' }`) and `cva` for its root. It uses `sw_thumbnails` with `img-fluid`, translated alt text or an empty alt, and lazy loading. Callers can override image attributes, including `alt` and `loading`. Without thumbnails the original image remains available.

## Override blocks

| Component | Blocks |
|---|---|
| `ViewsTheme:Cms:FeatureItems` | `title` replaces the section heading. `items` replaces the grid. The grid forwards `item` once per filtered entry, with the current `item` in scope. |
| `ViewsTheme:Cms:FeatureItems:Item` | `media`, `title` and `description` replace individual fields. Use an empty block to hide a field. |
