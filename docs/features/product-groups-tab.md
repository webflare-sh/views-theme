# Product groups tab (CMS element)

ViewsTheme-exclusive Shopping Experiences element (`views-product-groups-tab`) and matching single-slot CMS block (`views-product-groups-tab`, category `commerce`). Renders an optional heading followed by ViewsTheme [`Tabs`](tabs.md), where each tab displays a [`Product:Carousel`](carousel.md) fed from either a dynamic product group (`product_stream`) or a category (`category`), with an optional "Go to category" [`Button`](../conventions/ux-components.md) on category tabs.

## Composition

```
Cms:ProductGroupsTab (class-backed; no JS)
├─ Skip:Target          (when skipTarget)
├─ title                (optional <h2>)
├─ Tabs                 (owner JS: ARIA + keyboard)
│    ├─ Tabs:Tab × N    (custom name, else product stream / category name)
│    └─ Tabs:Panel × N
│         ├─ Product:Carousel  (no title; carousel label = tab name)
│         └─ Button            (optional link to category when source = category)
└─ #content-after-target-{skipTarget}
```

## Admin configuration

Registered as a CMS element from the Meteor App (`src/Resources/app/meteor-app/src/main.ts`) via `cms.registerCmsElement`, and paired with a named single-slot CMS block (`views-product-groups-tab`, category `commerce`) registered in `src/Resources/app/administration/src/cms/blocks.ts` via `cmsService.registerCmsBlock` (Shopware 6.7's SDK `cmsRegisterBlock` handler hardcodes `name: 'app-renderer'`, which would overwrite multiple blocks). Config, canvas preview, and element picker views are Vue 3 `<script setup lang="ts">` components using `@shopware-ag/meteor-component-library` and `@shopware-ag/meteor-admin-sdk` (`data.get` / `data.subscribe` / `data.update` scoped by `?elementId=…` and `data.repository('product_stream' | 'category')`). On the storefront, the block renders through `storefront/block/cms-block-views-product-groups-tab.html.twig` (with `cms-block-app-renderer.html.twig` retained for legacy saved blocks) into `storefront/element/cms-element-views-product-groups-tab.html.twig`.

| Field | Config key | Type / default | Notes |
|-------|------------|----------------|-------|
| Title | `title` | `string` (`''`) | Optional heading above the tabs |
| Groups | `groups` | `array` (`[]`, `required: true`) | Ordered collapsible list of group entries (add, remove, reorder) |
| Box layout | `boxLayout` | `standard` \| `image` \| `minimal` | Forwarded to `Product:Carousel` |
| Min. item width | `elMinWidth` | `number` or `null` (default) | Minimum product card width in whole pixels. Leave empty to use the carousel’s CSS default of `200px` |
| Max. products per tab | `productLimit` | `int` (`12`, clamped `1..50`) | Applied per tab in the CMS resolver |

Each entry in `groups.value`:

| Property | Type | Role |
|----------|------|------|
| `id` | `string` | Stable entry id (used for Vue keys and DOM tab/panel ids) |
| `sourceType` | `'product_stream'` \| `'category'` | Selects dynamic product group or category source |
| `productStreamId` | `?string` | Required when `sourceType === 'product_stream'` (`internal = false`) |
| `categoryId` | `?string` | Required when `sourceType === 'category'` (`type = 'page'`) |
| `name` | `string` | Optional tab label; falls back to the selected product stream or category name |
| `showCategoryButton` | `bool` | Only available when `sourceType === 'category'`; renders the "Go to category" button below the carousel |

## Data resolution (`ProductGroupsTabCmsElementResolver`)

- **`collect()`:** batches all unique valid `product_stream` and `category` UUIDs across configured groups into a single `CriteriaCollection`.
- **`enrich()`:** resolves each group in order via `ProductListingLoader` (visibility, closeout, variant grouping/previews, `cover` + `manufacturer` associations, `TOTAL_COUNT_MODE_NONE`), emits stream/category cache tags via `CacheTagCollector`, and writes `ProductGroupsTabStruct` (`list<ProductGroupsTabItem>`) to `$slot->setData(...)`.
  - Dynamic product groups use `AbstractProductStreamBuilder::enrichCriteria()` (catching `EntityNotFoundException|NoFilterException|ProductStreamException` and logging a warning so one broken stream never breaks the page).
  - Categories support both manual product assignment (`product.categoriesRo.id`) and product-stream-backed categories (`PRODUCT_ASSIGNMENT_TYPE_PRODUCT_STREAM`). Inactive categories are skipped; `showCategoryButton` is only enabled for `CategoryDefinition::TYPE_PAGE`.
  - Custom `name` takes precedence; otherwise the entity's translated name (falling back to untranslated `name`) is used.

## Storefront component (`Cms:ProductGroupsTab`)

| Prop | Default | Role |
|------|---------|------|
| `title` | `null` | Optional `<h2>` heading (blank strings normalize to `null`) |
| `groups` | `[]` | `element.data.tabs` (`iterable<ProductGroupsTabItem>`) |
| `boxLayout` | `'default'` | Forwarded to `Product:Carousel` |
| `itemWidth` | `null` | Forwarded to `Product:Carousel`, which renders `300`, `"300"` and `"300px"` as `300px` |
| `slotId` | `null` | Scopes tab/panel ids so multiple instances on one page never collide |
| `skipTarget` | `null` | CMS block id for [`Skip:Target`](carousel.md#skiptarget) + `#content-after-target-{id}` |
| `cva` | `{}` | Slots: `root`, `title`, `tabs`, `panel`, `carousel`, `actions`, `action`, `actionIcon` |

Nests: `title`, `tabs`, `carousel`, `action`. Override blocks: `skip`, `title`, `tabs`.

Empty groups (0 products) are dropped in `#[PostMount]`. When no group has products, `visible` is `false` and the template renders nothing, so `Cms:Element` / `Cms:Block` drop the empty block. For category tabs with `showCategoryButton`, the link is generated via `SeoUrlPlaceholderHandlerInterface` (`frontend.navigation.page`) and `categoryId` is forwarded to `Product:Carousel` as `referrerCategoryId`.

## Files

- Resolver: `src/Cms/ProductGroupsTabCmsElementResolver.php` (`src/Resources/config/services.xml`)
- Structs: `src/Struct/ProductGroupsTabStruct.php`, `src/Struct/ProductGroupsTabItem.php`, `src/Struct/ProductGroupsTabView.php`
- UX component: `src/Resources/views/components/Cms/ProductGroupsTab.{php,html.twig,cva.twig}`
- Storefront bridge: `src/Resources/views/storefront/element/cms-element-views-product-groups-tab.html.twig` (block rendered via `cms-block-app-renderer.html.twig`)
- Meteor App: `src/Resources/app/meteor-app/src/cms/product-groups-tab/*`, `src/Resources/app/meteor-app/src/main.ts`
- Snippets: `src/Resources/snippet/{en-GB,de-DE}/storefront.*.json`, `src/Resources/app/meteor-app/snippet/{en-GB,de-DE}.json`
- Tests: `tests/Unit/Cms/ProductGroupsTabCmsElementResolverTest.php`, `tests/Unit/Resources/views/components/Cms/ProductGroupsTabTest.php`

## Related

- [CMS layout](cms.md)
- [Tabs](tabs.md)
- [Carousel](carousel.md)
