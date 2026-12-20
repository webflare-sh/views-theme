# SEO and meta

Social images and structured data. The header logo is separate: [Logo](logo.md).

## Social images

On pages that are not a product page, `og:image` and `twitter:image` use the first non-empty value:

1. `theme_config('sw-logo-desktop')` (inherited Storefront field)
2. `theme_config('page-logo')` (theme Media field)

Product pages keep the product image. Shopware's product meta template replaces the Open Graph block with the product's Open Graph media, or the cover. Favicon (`sw-logo-favicon`) and the apple-touch icon (`sw-logo-share`) stay on those Storefront fields.

The two blocks live in `storefront/layout/meta.html.twig`: `layout_head_meta_tags_image_og` and `layout_head_meta_tags_image_twitter`.

## Structured data

JSON-LD only. Shops turn it on and then clear the cache:

```bash
bin/console feature:enable JSON_LD_DATA
bin/console cache:clear
```

With `JSON_LD_DATA` on, Shopware prints WebSite, Organization, WebPage (ItemPage on the product page), BreadcrumbList and Product. That output matches the Storefront theme, except the Organization `logo` below.

With `JSON_LD_DATA` off, the theme does not emit Product microdata:

- The product page wrapper has no `itemscope` and no `itemtype="https://schema.org/Product"` (`storefront/page/content/product-detail.html.twig`).
- `Product:Description` has no `itemprop="description"`.
- `Product:DeliveryInformation` has no availability `itemprop`.

Shopware's other microdata (WebPage on `<html>`, breadcrumb, navigation) is unchanged. There is no microdata parity work.

### Organization logo

The Organization `logo` is set in Shopware's `storefront/layout/structured-data/json-ld-organization.html.twig` from `theme_config('sw-logo-desktop')` only. ViewsTheme does not fall back to `page-logo` there.

There is no public extension point that can change only that value. Falling back inside the resolved theme config would also change the JSON-LD WebPage `image` and `primaryImageOfPage`, and the WebPage microdata image, which stay on the Storefront field. Extending that Storefront template is not how this theme adds the value. Shops that need the Organization logo set `sw-logo-desktop`.

## Files

`storefront/layout/meta.html.twig` · `storefront/page/content/product-detail.html.twig` · `components/Product/Description.html.twig` · `components/Product/DeliveryInformation.html.twig`

## Related

- [Logo](logo.md)
- [Buy container](buy-container.md)
- [Google Analytics](analytics.md) — `view_item` uses the page product independently of the JSON-LD feature flag
- [Breadcrumb](breadcrumb.md)
