# GARAN label

EU commercial-guarantee mark for a product that carries a confirmed manufacturer guarantee. The theme component follows the product data the same way Shopware core does. There is no plugin setting.

A product without a guarantee renders nothing. The same is true when the storefront route `frontend.product.garan-label` is not registered: `vi_path` returns null and the label is left out, so the page still renders.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Product:GaranLabel` | Nested label graphic, trigger, and modal. Hidden unless the product (or the line item's stored label) has a guarantee |
| `Product:GaranLabel:Body` | Empty mount inside the modal. Filled when the modal opens |
| `Product:BuyContainer` | Mounts the label for the product on the product page and in the CMS buy box |
| `LineItem:Product` | Mounts the label on a product line item when `referencedId` is set |

The label uses `Button` and `Modal` (`Modal:Open` opens the dialog). It does not use a Storefront theme template.

## When it shows

On the product page the product must be guarantee-confirmed, `guaranteeMonths|sw_garan_label_duration` must return a term, and both the manufacturer name and the manufacturer number must be set. That is the same gate as core's buy widget. 36 months formats as the term `3` (full years; a half year is `2,5`). Months of 24 or less, or not a multiple of 6, are not a label.

The button shows the nested framework graphic (`@Framework/garan/nested-label.svg.twig`) and the core text `detail.garanLabelShowLink` ("Show GARAN label"). A guarantee terms URL (`guaranteeTermsUrl`, or `guaranteeTermsMedia.url` when that field exists) is a second link, `detail.garanTermsLink`.

On a line item:

| Case | Label |
|------|--------|
| `payload.garanLabel.guaranteeMonths` formats to a term | Nested graphic from that term. Cart, drawer, confirm, and (when the order stored the label) finish and account orders |
| Payload has no `garanLabel`, and the line is not an order | `referencedId\|sw_garan_label_nested` until feature `v6.8.0.0`, same fallback as core |
| Order line item (`displayMode` `order`) without a stored label | Nothing. No product lookup |
| Payload stores `garanLabel: null`, or the months do not format | Nothing |

`LineItem` sets `displayMode` to `order` for an order line item and `default` for a cart line item. Order rows use `productId` for the modal URL. Cart rows use `referencedId`.

Core shows this graphic on product line items in the offcanvas cart, so the cart drawer shows it too. Finish and account order rows follow core's order mode.

The line-item trigger is the graphic only. Its accessible name is `detail.garanLabelTitle`.

## Modal

Opening the trigger loads the URL from `vi_path('frontend.product.garan-label')` into the modal body and opens the theme modal. The route response is core pseudo-modal markup: the title element is removed because the modal header already uses `detail.garanLabelTitle`. The rest (the full label and the Your Europe link) is the body.

Each open fetches again. Closing the modal clears the body. The markup is not kept for the next open.

## Key source files

| Area | Path |
|------|------|
| Label | `src/Resources/views/components/Product/GaranLabel.{html.twig,cva.twig,css,js}` |
| Modal body | `src/Resources/views/components/Product/GaranLabel/Body.{html.twig,cva.twig,js}` |
| Buy box | `src/Resources/views/components/Product/BuyContainer.html.twig` |
| Line item | `src/Resources/views/components/LineItem/Product.html.twig`, `src/Resources/views/components/LineItem.php` |
| Route helper | `src/Twig/ViPath.php` (`vi_path`) |
