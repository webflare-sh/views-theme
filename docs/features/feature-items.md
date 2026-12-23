# Feature items

In Shopping Experiences, add **Feature items** from the **Commerce** category. The `views-feature-items` block has one `content` slot with the matching element. It displays an optional heading above a responsive list. Each item can contain an image, a title, a description or any combination of the three.

## Editing the list

A new element starts with three blank items. Open an item to edit it. The editor uses the title or a localized item number for the collapsible heading. **Add item** opens the new entry immediately. Moving an item preserves its expanded state. Removing the last entry saves an empty list.

| Static field | Default | Stored value |
|---|---|---|
| `title` | Empty string | Optional section heading |
| `elMinWidth` | Empty string | Minimum grid track width. The theme default is 220px |
| `items` | Three blank entries | Ordered array of `{ id, title, description, mediaId }` |

An item's `id` identifies the entry across edits. Array position determines display order. The image picker stores only a media UUID or `null`. It shares selection, replacement, removal and validation with [Newsletter registration](newsletter.md#newsletter-registration-block). The move and remove controls are shared with [Product groups tab](product-groups-tab.md).

The editor and canvas use a separate dataset per CMS element ID. Each mounted view batches missing image IDs into a single media search and caches results by ID. The canvas shows plain-text excerpts. The picker and blank starter list use a three-item wireframe. Placeholders and item numbers appear only in the editor.

## Storefront behavior

`FeatureItemsCmsElementResolver` collects distinct valid media UUIDs from the static `items` field in one `Criteria` object per slot. Without valid IDs it skips collection. Enrichment uses the result to create a `FeatureItemsStruct` with an ordered list of `FeatureItem` objects. Repeated references share the image and add only one `MediaRoute` cache tag per distinct resolved image.

Missing, private, spatial, non-image and URL-less media leave the remaining text visible. Titles are escaped. Descriptions use the newsletter's explicit `sw_sanitize` allowlist for headings, paragraphs, emphasis, links, lists and quotes. Empty editor markup such as `<p>&nbsp;<br></p>` contributes no description. An item without visible text or a resolved image disappears. With no visible items, the heading and scoped styles disappear too, allowing [CMS layout](cms.md) to suppress the empty slot and block.

During unused-media cleanup, `CmsMediaSubscriber` reads translated slot configs with matching slot IDs and version IDs. It checks only `views-feature-items` at `items.value[*].mediaId` and `views-newsletter` at `media.value`. PHP extracts references and intersects them with the current cleanup candidates. MySQL and MariaDB use the same query.

## Component API

| `ViewsTheme:Cms:FeatureItems` prop | Default | Purpose |
|---|---|---|
| `title` | `null` | Optional `h2` above the list. Item titles use `h3` |
| `items` | `[]` | Ordered list from `element.data.items` |
| `itemWidth` | `null` | Positive number or CSS length in `px`, `rem`, `em` or `vw`. Unitless values become pixels |
| `slotId` | `null` | Scope for the width override, limited to letters, digits, underscores and hyphens |
| `cva` | `{}` | Class overrides for `root`, `title`, `items`, `item`, `media`, `itemTitle` and `description` |

The six nested slots also accept attributes. The `items` slot is a [Grid](grid.md) with `columns="custom"`, `gap="md"` and `role="list"`. Each child has `role="listitem"`. Tracks use `auto-fit` and shrink to the available width in a narrow sidebar. With a valid width and slot ID, a scoped style assigns `--vi-feature-items-item-w` on `[data-cms-element-id="…"]`. Otherwise the CSS fallback is `220px`. Cards use natural content heights.

`ViewsTheme:Media` takes a resolved image as `media`, an optional `sizes` map (default `{ default: '100vw' }`) and `cva` for its root. It uses `sw_thumbnails` with `img-fluid`, translated alt text or an empty alt, and lazy loading. Callers can override image attributes, including `alt` and `loading`. Without thumbnails the original image remains available.
