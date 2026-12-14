# Address

Formatted address lines and the shipping + billing **pair**. Theme-owned display primitives. Account overview, addressbook listing, and edit-order recap consume these tags — [account pages](account.md).

Do **not** use `Address:Item` or `Address:Manager:Item` for checkout recap cards. Those are listing and picker rows.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Address` | Class VM; renders optional shipping-unavailable `Alert` and delegates formatted lines to [`Address:Format`](address-format.md) (forwarding field blocks via `{% vi_block %}`). Default typography lives on `Address:Format` (first line semibold ink, remaining lines 14px muted); callers (`Checkout:Addresses`, `Address:Manager:Item`, `Address:Manager:Item:Hero`) customize lines via the `format` nest (`:format:cva`) |
| `Address:Format` | Country-aware line renderer (translated `addressFormat` with fallback to `CountryDefinition::DEFAULT_ADDRESS_FORMAT`) — [address format](address-format.md) |
| `Address:List` | Shipping + billing pair as **one** panel (white, 1px linen, `rounded-4`) with a linen divider between the two columns, like `Checkout:Addresses`. Columns: 24px padding, `fs-4` semibold title. Hide shipping, equal-id copy, optional action slots, optional built-in edit link |
| `Checkout:Addresses` | Class VM for the confirm and success sections: customer `active*` addresses (or, read-only, the addresses it is given) mounted as `Address`, section title `checkout.confirmAddresses`, `Address:Manager:Action` unless `readOnly`. Not `Address:List` |
| `Checkout:Success:Addresses` | Class VM, extends `Order:Addresses`: order addresses (6.7 vs 6.8 delivery) → read-only `Checkout:Addresses`, no change actions |
| `Address:Item` / `ItemActions` | Addressbook **listing** row. `Address:Item` owns the card chrome and the default-address `Badge` (pill, above the lines); `ItemActions` is a ruled footer of ink `link` buttons (edit, delete, set default). Listing page owner is [`Account:Addressbook`](account.md) |
| `Address:Manager:*` | Picker modal — [address manager](address-manager.md) |
| `Address:Editor` / `Account:Form:Personal` / `Address:Form` | Create/edit forms — [address manager](address-manager.md) / [checkout register](checkout-register.md) |

## Composition

```
Address                          (class VM; shipping Alert + Address:Format with forwarded vi_block slots)
Address:List
├─ Grid
│    ├─ shipping card → Address or equal text  (+ shippingActions nest)
│    └─ billing card → Address or equal text  (+ billingActions nest)
Checkout:Addresses               (class VM; not Address:List)
├─ h2 checkout.confirmAddresses
└─ panel
     ├─ shipping column → Address + Address:Manager:Action
     └─ billing column → Address (or equal copy in content) + Address:Manager:Action
Checkout:Success:Addresses       (class VM, extends Order:Addresses)
└─ Checkout:Addresses       (readOnly; order addresses; no Address:Manager:Action)
Address:Item
└─ Address
Address:Manager:Item:Hero   (address in use)
└─ Address:Manager:Item
     └─ Form:Selection (Hero overrides label with status + Address; empty description and trailing)
Address:Manager:Item         (available row)
└─ Form:Selection (label → Address; empty description)
```

## Address

Class view-model. `address` is `CustomerAddressEntity|OrderAddressEntity|null`. `#[PostMount]` sets `showWarning` when `showShippingWarning` is true and the country is missing or `shippingAvailable` is false (and populates the trimmed field properties on the VM).

When `address` is non-null, `Address` delegates formatted line rendering to [`Address:Format`](address-format.md) and forwards all field blocks via `{% vi_block %}`: `salutation`, `title`, `firstName`, `lastName`, `company`, `department`, `street`, `additionalLine1`, `additionalLine2`, `zipcode`, `city`, `countryState`, `country`, `phone`. There is no `fullName` block. Callers replace a field with `<twig:block name="street">` (etc.); `segment.value` (plus `segment.additionalLine1` / `segment.additionalLine2` on `street`) is in scope.

| Prop | Default | Notes |
|------|---------|--------|
| `address` | `null` | `CustomerAddressEntity` or `OrderAddressEntity` |
| `showShippingWarning` | `false` | When true, `Alert` with `address.countryNoShippingAlert` |
| `cva` | `{}` | Root `vi-address` + `format` nest (`''`). Style lines via `format:*` (`:format:cva`, `format:class`, `format:line:class`) |

## Address:List

Anonymous. Below `md` the columns stack with the divider on top of the visually second column; from `md` they are equal columns (`flex: 1 1 0`) with the divider on its left (`Address/List.css`, `data-divided`). The divider is set on the visually second column only, and not at all when shipping is hidden. Shipping card is omitted when `hideShippingAddress`. When both ids match and shipping is visible, `equalText` goes on the **visually second** card: billing when `shippingFirst` (checkout), shipping when `shippingFirst` is false (account billing-first). The first card always shows the live address.

| Prop | Default | Notes |
|------|---------|--------|
| `billingAddress` / `shippingAddress` | required | |
| `hideShippingAddress` | `false` | |
| `addressesEqual` | billing id === shipping id | Pass to override |
| `shippingFirst` | `true` | DOM stays shipping then billing. `false` → Bootstrap `order-1` / `order-2` so billing paints first |
| `showShippingWarning` | `false` | Shipping card only (confirm passes `true`) |
| `editable` | `false` | Renders the default `Edit address` link (`color: none`, `link: true`, `frontend.account.address.edit.page`) in each card’s `*Actions` slot. Account overview and addressbook pass `true`; override the slot blocks for anything else |
| `shippingTitle` | `checkout.shippingAddressHeader` | Account: `account.overviewShippingHeader` |
| `billingTitle` | `checkout.billingAddressHeader` | Account: `account.overviewBillingHeader` |
| `equalText` | `checkout.addressEqualText` | Account: `account.overviewAddressEqual` |
| `cva` | `{}` | Root `vi-address-list` |

Nests: `panel`, `shipping`, `billing`, `title`, `body`, `equal`, `edit`. Blocks: `shipping` / `billing` (whole card), `shippingActions` / `billingActions` (footer; empty by default).

## Adapters

`Checkout:Addresses` is a class view-model. `#[PostMount]` resolves customer `activeBillingAddress` / `activeShippingAddress` and `page.hideShippingAddress`, and builds the card list. Each card keeps the customer address entity. The template owns the section and the `checkout.confirmAddresses` title, mounts `Address` for the lines (passing `:format:cva` to map `line.variants.first` `true` → `vi_class('name')` and `false` → `vi_class('line')`), and puts `Address:Manager:Action` on each column (`tab` shipping/billing, fallback `href` `frontend.account.address.edit.page`). When billing matches shipping, that column passes no address and overrides `Address`’s `content` with the equal copy. Nests: `title`, `panel`, `shipping`, `billing`, `shippingChange`, `billingChange`. See [checkout confirm](checkout-confirm.md) and [address manager](address-manager.md).

`Checkout:Addresses` takes `readOnly`. Then it does not fall back to the customer’s addresses, omits `Address:Manager:Action`, and never shows the shipping warning. It accepts customer or order address entities.

`Order:Addresses` resolves order billing + delivery shipping in `#[PostMount]` (6.7 `order.deliveries.first` vs 6.8 `primaryOrderDelivery`) and renders `Address:List` (account pages). `Checkout:Success:Addresses` extends it and renders the read-only `Checkout:Addresses` panel instead. No manager. See [checkout success](checkout-success.md) and [account pages](account.md).

## Out of scope

- `Address:Card` — extract later if a standalone titled card is needed

## Files

`components/Address.*` · `components/Address/Format.*` · `components/Address/List.*` · adapters `components/Checkout/Addresses.*` · `components/Order/Addresses.*` · `components/Checkout/Success/Addresses.*` (extends `Order:Addresses`, renders `Checkout:Addresses`)

## Related

- [Address format](address-format.md)
- [Address manager](address-manager.md)
- [Account pages](account.md)
- [Checkout confirm](checkout-confirm.md)
- [Checkout success](checkout-success.md)
- [Checkout register](checkout-register.md)
- [Grid](grid.md)
