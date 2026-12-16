# GARAN label

EU commercial-guarantee mark for a product that carries a confirmed manufacturer guarantee. The theme component follows the product data the same way Shopware core does. There is no plugin setting.

A product without a guarantee renders nothing.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Product:GaranLabel` | Product page: nested graphic, full label, and show/hide toggle. Line items: nested graphic and modal. Hidden unless the product (or the line item's stored label) has a guarantee |
| `Product:BuyContainer` | Mounts the label for the product on the product page and in the CMS buy box |
| `LineItem:Product` | Mounts the label on a product line item when `referencedId` is set |

The label uses `Button`. Line items also use `Modal` (`Modal:Open` opens the dialog). It does not use a Storefront theme template.

## Product page

The product must be guarantee-confirmed, `guaranteeMonths|sw_garan_label_duration` must return a term, and both the manufacturer name and the manufacturer number must be set. That is the same gate as core's buy widget. 36 months formats as the term `3` (full years; a half year is `2,5`). Months of 24 or less, or not a multiple of 6, are not a label.

The page does not open a modal and does not call `frontend.product.garan-label`. The nested graphic (`@Framework/garan/nested-label.svg.twig`) is a button. Under it, a second button uses `detail.garanLabelShowLink` ("Show GARAN label"). Either control expands the full label in place (`@Framework/garan/label.svg.twig`) and the text becomes `detail.garanLabelHideLink`. The toggle sets `aria-expanded` and `aria-controls`. Clicking the graphic again, or the text, collapses it and moves focus to the text button. The text sits under the graphic, including on mobile.

The full label's Your Europe link is Shopware's `sw_garan_label_link` filter, read through `vi_garan_label_link`. That filter is part of Shopware 6.7.17. When it is not registered the full label still expands, without the external link.

A guarantee terms URL (`guaranteeTermsUrl`, or `guaranteeTermsMedia.url` when that field exists) is a link, `detail.garanTermsLink`.

`sw_garan_label_link` is part of Shopware 6.7.17. The full label uses it the same way core does.

## Line items

| Case | Label |
|------|--------|
| `payload.garanLabel.guaranteeMonths` formats to a term | Nested graphic from that term. Cart, cart drawer, checkout register aside, confirm, and (when the order stored the label) finish, the account order list, and account order edit |
| Payload has no `garanLabel`, and the line is not an order | `referencedId\|sw_garan_label_nested` until feature `v6.8.0.0`, same fallback as core |
| Order line item (`displayMode` `order`) without a stored label | Nothing. No product lookup |
| Payload stores `garanLabel: null`, or the months do not format | Nothing |
| The storefront route is not registered | Nothing. `vi_path` returns null and the row still renders |

`LineItem` sets `displayMode` to `order` for an order line item and `default` for a cart line item. Order rows use `productId` for the modal URL. Cart rows use `referencedId`.

The line-item trigger is the graphic only. Its accessible name is `detail.garanLabelTitle`.

## Line-item modal

Opening the trigger loads `vi_path('frontend.product.garan-label', { productId })` into the modal body. That route is Shopware 6.7.17 or newer. The response is core pseudo-modal markup: the title element is removed because the modal header already uses `detail.garanLabelTitle`. The rest (the full label and the Your Europe link) is the body.

The modal root has `tabindex="-1"`. When it opens, focus moves into the dialog. Closing it, including with Escape or the close button, returns focus to the trigger. Each open fetches again. Closing clears the body. The markup is not kept for the next open.

## Key source files

| Area | Path |
|------|------|
| Label | `src/Resources/views/components/Product/GaranLabel.{html.twig,cva.twig,css,js}` |
| Buy box | `src/Resources/views/components/Product/BuyContainer.html.twig` |
| Line item | `src/Resources/views/components/LineItem/Product.html.twig`, `src/Resources/views/components/LineItem.php` |
| Route helper | `src/Twig/ViPath.php` (`vi_path`, line items only) |
| Your Europe link | `src/Twig/ViGaranLabelLink.php` (`vi_garan_label_link`) |
