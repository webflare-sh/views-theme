# Preferred delivery date

Optional "preferred delivery date" picker on the checkout confirm page. The selected date is persisted as a custom field on the order.

## Features

- Native `<input type="date">` picker on `checkout/confirm` alongside the customer comment
- Read-only echo on `checkout/finish` when the order custom field is set ([checkout success](checkout-success.md))
- Min date is today (never in the past); max date is today plus a configurable number of days
- Submitted with the standard confirm-order form — no custom AJAX route for persistence
- Preferred, not required: empty value writes no custom field
- Configurable order custom-field key (default `preferred_delivery_date`)
- Master toggle via plugin configuration

## Configuration

| Setting | Config key | Default |
|---------|------------|---------|
| Active | `ViewsTheme.config.deliveryDateActive` | off |
| Custom field key | `ViewsTheme.config.deliveryDateCustomFieldKey` | `preferred_delivery_date` |
| Maximum days from today | `ViewsTheme.config.deliveryDateMaxDays` | `30` |

See [Configuration](../configuration.md).

## How it works

### Component

Rendered by `<twig:ViewsTheme:Checkout:DeliveryDateSelection />` inside [`Checkout:Additions`](checkout-confirm.md) (the pen “Before you order” box, next to the customer comment). `Checkout:Additions` mounts it only when the delivery-date extension is active. The box chrome stays on Additions. Comment sessionStorage stays on `Checkout:Confirm:Comment`. `Checkout:Aside` mounts Additions above `Checkout:Summary` (that column stacks after main on mobile). The confirm bridge mounts `Checkout:Confirm` — see [checkout-confirm](checkout-confirm.md). The page subscriber below is unchanged.

The confirm box passes an empty `title`. The picker renders the headline only when `title` is not empty. Callers that omit `title` still get `checkout.preferredDeliveryDateHeader`. The success-page title stays that snippet.

The field is [`Form:Input`](form-input.md) with `type="date"`. `label` and `helpText` map to `label` and `description`. `min`, `max`, and `form="confirmOrderForm"` are nested `input:*` attributes. `name` is `viewsThemeDeliveryDate`.

Self-closing `<twig:… />` compiles to `component()` and does not inherit `page`. `Checkout:Aside` passes `page` into Additions (same hand-off as the summary). Additions passes `page.extensions.viewsTheme.deliveryDate` into `deliveryDate`. When called directly, the picker falls back to the page extension or an empty map. It still renders a date input without bounds if the dates are missing.

Conventions:

- UX component (`cva` + `attributes`)
- `data-component="ViewsTheme:Checkout:DeliveryDateSelection"` for co-located JS
- `Form:Input` associated via `input:form="confirmOrderForm"` and `name="viewsThemeDeliveryDate"`

### Page subscriber

`CheckoutConfirmPageSubscriber` on `CheckoutConfirmPageLoadedEvent` attaches field configuration under `page.extensions.viewsTheme.deliveryDate`:

| Key | Meaning |
|-----|---------|
| `active` | Feature enabled |
| `min` | Earliest selectable date (today) |
| `max` | Latest selectable date |
| `customFieldKey` | Order custom-field key |

Custom callers must check `deliveryDate.active` before mounting the picker.

### Success page

`Checkout:Success:Aside` reads the configured order custom field (default `preferred_delivery_date`). It shows the additions box for a comment or a date and mounts `Checkout:Success:DeliveryDate` only for a nonempty date. The display component formats the supplied date with `format_date`. Custom callers must apply the same check.

### Persistence

`CheckoutOrderPlacedSubscriber` on `CheckoutOrderPlacedEvent`:

1. Reads `viewsThemeDeliveryDate` from the main request, falling back to the current request if the main request is absent.
2. Accepts only a valid `YYYY-MM-DD` string from today through today plus the maximum days, inclusive. Limits below one default to 30 days.
3. Writes the date via `order.repository` under the configured key. Blank keys default to `preferred_delivery_date`.

Missing or invalid values, including arrays and strings containing null bytes, are ignored without an order write.

### Storefront JavaScript

Co-located `Checkout/DeliveryDateSelection.js` (`ShopwareComponent`) reads `min` / `max` from the input and clamps out-of-window values on change.

## Key source files

| Area | Path |
|------|------|
| Confirm page subscriber | `src/Subscriber/CheckoutConfirmPageSubscriber.php` |
| Order placed subscriber | `src/Subscriber/CheckoutOrderPlacedSubscriber.php` |
| Component | `src/Resources/views/components/Checkout/DeliveryDateSelection.html.twig` |
| Additions box | `src/Resources/views/components/Checkout/Additions.html.twig` |
| Success display | `src/Resources/views/components/Checkout/Success/DeliveryDate.html.twig` |
| JS | `src/Resources/views/components/Checkout/DeliveryDateSelection.js` |

## Related

- [Checkout confirm](checkout-confirm.md)
- [Checkout success](checkout-success.md)
