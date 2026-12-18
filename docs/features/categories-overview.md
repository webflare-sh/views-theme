# Categories overview (CMS element)

ViewsTheme-exclusive Shopping Experiences element (`views-categories-overview`) and matching single-slot CMS block (`views-categories-overview`, category `commerce`). Renders a heading (optional custom title, falling back to the `viewsTheme.cms.categoriesOverview.defaultTitle` snippet — "Our categories" / "Unsere Kategorien") above a responsive [`Grid`](grid.md) of linked category cards showing each category's image (or `vi_icon('placeholder')` when no image is assigned) and name.

## Composition

```
Cms:CategoriesOverview (class-backed; no JS)
├─ Skip:Target          (when skipTarget)
├─ title                (<h2>: custom title or viewsTheme.cms.categoriesOverview.defaultTitle)
├─ items                (role="list", d-grid gap-4; responsive tracks via --vi-categories-overview-repeat and --vi-categories-overview-item-w)
│    └─ item × N        (role="listitem")
│         └─ link       (<a> when url is present, else <div>)
│              ├─ media (sw_thumbnails when media.url exists, else vi_icon('placeholder'))
│              └─ name  (translated category name)
└─ #content-after-target-{skipTarget}
```

## Admin configuration

Registered as a CMS element from the Meteor App (`src/Resources/app/meteor-app/src/main.ts`) via `cms.registerCmsElement`, and paired with a named single-slot CMS block (`views-categories-overview`, category `commerce`) registered in `src/Resources/app/administration/src/cms/blocks.ts` via `cmsService.registerCmsBlock` (Shopware 6.7's SDK `cmsRegisterBlock` handler hardcodes `name: 'app-renderer'`, which would overwrite multiple blocks). Config, canvas preview, and element picker views live under `src/Resources/app/meteor-app/src/cms/categories-overview/`. On the storefront, the block renders through `storefront/block/cms-block-views-categories-overview.html.twig` into `storefront/element/cms-element-views-categories-overview.html.twig`.

| Field | Config key | Type / default | Notes |
|-------|------------|----------------|-------|
| Title | `title` | `string` (`''`) | Optional heading above the grid; blank falls back to "Our categories" (`viewsTheme.cms.categoriesOverview.defaultTitle`) |
| Categories | `categories` | `string[]` (`[]`, `required: true`) | List of category UUIDs (`type` in `page` \| `link`), selectable via multi-select |
| Minimal item width | `elMinWidth` | `string` (`''`) | Forwarded as `itemWidth` → `--vi-categories-overview-item-w` (`grid-template-columns: repeat(var(--vi-categories-overview-repeat, auto-fit), minmax(min(100%, var(--vi-categories-overview-item-w, 220px)), 1fr))`) |

## Data resolution (`CategoriesOverviewCmsElementResolver`)

- **`collect()`:** batches unique valid category UUIDs into a single `Criteria` with the `media` association.
- **`enrich()`:** preserves the configured order, skips missing or inactive categories, adds `NavigationRoute::ALL_TAG` once via `CacheTagCollector` when category IDs are configured, resolves URLs through `AbstractCategoryUrlGenerator` (supporting both page and link categories, plus `linkNewTab`), and writes `CategoriesOverviewStruct` (`list<CategoriesOverviewItem>`) to `$slot->setData(...)`.

## Storefront component (`Cms:CategoriesOverview`)

| Prop | Default | Role |
|------|---------|------|
| `title` | `null` | Optional `<h2>` heading; blank strings normalize to `null` and fall back to the `viewsTheme.cms.categoriesOverview.defaultTitle` snippet |
| `categories` | `[]` | `element.data.categories` (`iterable<CategoriesOverviewItem>`) |
| `itemWidth` | `null` | Minimum item width (`220px`, `220`, `16rem`); sanitized in `#[PostMount]` and applied via a component-scoped `<style>` tag (`[data-cms-element-id="…"] { --vi-categories-overview-item-w: …; }`) |
| `slotId` | `null` | CMS slot id (`element.id`), matching `Cms:Element`'s `data-cms-element-id` wrapper |
| `skipTarget` | `null` | CMS block id for [`Skip:Target`](carousel.md#skiptarget) + `#content-after-target-{id}` |
| `cva` | `{}` | Slots: `root`, `title`, `items`, `item`, `link`, `media`, `image`, `placeholder`, `name` |

Nests: `title`, `items`, `item`, `link`, `media`, `placeholder`, `name`. Override blocks: `skip`, `title`, `items`, `item`.

CSS tokens (`components/Cms/CategoriesOverview.css`):

| Token | Default | Role |
|-------|---------|------|
| `--vi-categories-overview-repeat` | `auto-fit` | Grid `repeat()` mode/count (`auto-fit`, `auto-fill`, or track count) |
| `--vi-categories-overview-item-w` | `220px` | Minimum card track width (`minmax(min(100%, var(...)), 1fr)`) |
| `--vi-categories-overview-image-ar` | `4 / 3` | Category image / placeholder container aspect ratio |
| `--vi-categories-overview-image-fit` | `cover` | Category image `object-fit` |

When no active categories are resolved, `visible` is `false` and the template renders nothing, so `Cms:Element` / `Cms:Block` drop the empty block.

## Files

- Resolver: `src/Cms/CategoriesOverviewCmsElementResolver.php` (`src/Resources/config/services.xml`)
- Structs: `src/Struct/CategoriesOverviewStruct.php`, `src/Struct/CategoriesOverviewItem.php`
- UX component: `src/Resources/views/components/Cms/CategoriesOverview.{php,html.twig,cva.twig,css}`
- Storefront bridge: `src/Resources/views/storefront/element/cms-element-views-categories-overview.html.twig` (block rendered via `cms-block-app-renderer.html.twig`)
- Meteor App: `src/Resources/app/meteor-app/src/cms/categories-overview/*`, `src/Resources/app/meteor-app/src/main.ts`, `src/Resources/app/meteor-app/src/App.vue`
- Snippets: `src/Resources/snippet/{en-GB,de-DE}/storefront.*.json`, `src/Resources/app/meteor-app/snippet/{en-GB,de-DE}.json`
- Tests: `tests/Unit/Cms/CategoriesOverviewCmsElementResolverTest.php`, `tests/Unit/Resources/views/components/Cms/CategoriesOverviewTest.php`

## Related

- [CMS layout](cms.md)
- [Grid](grid.md)
- [Product groups tab](product-groups-tab.md)
