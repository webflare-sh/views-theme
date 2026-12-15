# Error pages (404 and maintenance)

Theme-owned 404 and maintenance pages. Content, texts (core `general.*` snippets) and illustrations follow the core pages; the maintenance page shows the theme logo (`Page:Logo`).

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Page:NotFound` | Illustration (`assets/illustration/404_error.svg`), heading `general.404ErrorPageHeader`, text `general.404ErrorDescription`, `Button` link to the home page (`general.404ErrorReturn`) |
| `Page:Maintenance` | Header with `Page:Logo`, main area and footer links. Without a maintenance CMS page: illustration (`assets/illustration/maintenance_mode.svg`), `general.maintenanceModeHeader` / `general.maintenanceModeDescription`. With a CMS page (`cmsPage` prop): `.cms-page {cssClass}` wrapper around the `cms` block. Footer: imprint / privacy links (`frontend.maintenance.singlepage`) when `core.basicInformation.imprintPage` / `privacyPage` are set |
| Illustrations | `src/Resources/app/storefront/src/assets/illustration/{404_error,maintenance_mode}.svg` (core Storefront illustrations, MIT). The theme `asset` folder replaces the Storefront assets, so the theme ships them |

## Storefront bridges

| Template | Renders |
|----------|---------|
| `storefront/page/error/error-404.html.twig` | `Page:NotFound` in `base_content`. Header, footer and the page title (`page/error/meta.html.twig`) stay as in core |
| `storefront/page/error/error-maintenance.html.twig` | Core noscript notice + `Page:Maintenance` in `error_maintenance_body_inner`; a maintenance CMS page is rendered into its `cms` block through `page/content/detail.html.twig` (theme CMS layout). Cookie bar, scroll-up and the 30 s reload script stay as in core |

## Props

`Page:NotFound`: `illustration`, `title`, `description`, `returnLabel`, `returnHref` (all default to the core values), `cva`. CVA slots: `root`, `container`, `illustration`, `title`, `description`, `actions`; nest `button` (`Button`).

`Page:Maintenance`: `cmsPage`, `imprintPageId`, `privacyPageId`, `illustration`, `title`, `description`, `cva`. CVA slots: `root`, `header`, `headerContainer`, `logo`, `main`, `cms`, `fallback`, `illustration`, `title`, `description`, `footer`, `links`, `link`. Blocks: `header`, `main`, `cms`, `fallback`, `footer`.

## Files

`components/Page/{NotFound,Maintenance}.{html.twig,cva.twig}` · `storefront/page/error/{error-404,error-maintenance}.html.twig` · `app/storefront/src/assets/illustration/`
