# Wishlist

Theme-owned wishlist: product toggle, header/nav badge, guest localStorage and logged-in core APIs. No core `AddToWishlist` / `WishlistStorage` / `WishlistWidget` on theme UI.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Wishlist` | One owner per page when enabled (`d-contents` root). Handles loading, guest storage, logged-in HTTP, merge on login and `pruneGuestIds(ids)`. Emits `Wishlist:Changed` and `Wishlist:Merged`. |
| `Wishlist:GuestPage` | Guest wishlist page loader: POSTs theme-stored guest IDs (newest first, max 100) to `frontend.wishlist.guestPage.pagelet`, injects and mounts cards, prunes unresolved IDs via `Wishlist.pruneGuestIds` |
| `Wishlist:MergeHint` | Fixed post-login notice rendered inside `Wishlist` when logged in; listens for `ViewsTheme:Wishlist:Merged`, shows `wishlist.wishlistMergeHint` (`Alert` + `Close` → `close()`) |
| `Product:Action:Wishlist` | Product heart Button; emits `Wishlist:Toggle`; syncs `aria-pressed` / label from `Changed`; optional `removeCard` removes card and reloads when empty |
| `Wishlist:Action` | Header / nav link to wishlist page (`Button` + badge + live region) |
| `Count` | Count pill from `Changed` (`countKey: wishlistCount` on late mount, optional live region) |

## Wire-up

When `core.cart.wishlistEnabled` is on, `storefront/layout/header.html.twig` mounts `ViewsTheme:Wishlist` immediately after `</header>` regardless of the [sticky header setting](../configuration.md#header). This keeps `Wishlist:MergeHint` (1041) outside the sticky header’s stacking context (1020) so it appears above `Cookie:Bar` (1040).

Checkout registration, confirmation, completion and account order editing replace the standard header with `Page:Header:Minimal`. It mounts its own owner through the `wishlist` prop, which defaults to `core.cart.wishlistEnabled`, so guest wishlists can merge immediately after login.

- Header: `Wishlist:Action` via `Page:Header:Actions` nest `wishlist` (default `label: false`; classes on CVA slot `wishlist`)
- Nav drawer title (`Navigation:Drawer:Header`): `Wishlist:Action` with drawer-scoped `badgeId` / `liveId`. Chrome is Header CVA (`wishlist`, `wishlistLabel`); override via Header `:cva` / `wishlist:class`, or forward `Wishlist:Action` CVA with `wishlist:cva`
- Wishlist page bridge: `storefront/page/wishlist/index.html.twig` renders core `wishlist-pagelet.html.twig` for logged-in customers and mounts `Wishlist:GuestPage` for guests
- Listing box: `Product:Action:Wishlist` on Cover `append`, `appearance="circle"`; `layout="wishlist"` enables `removeCard: true` on the heart and `showManufacturer` / `showDelivery` on `Product:Box:Body`; the delivery line is `Wishlist:DeliveryInformation` (same states, order and `wishlist.*` texts as the core wishlist delivery information: pre-order, available, closeout sold out, restock; no inactive state and no shipping-free line, unlike `Product:DeliveryInformation`)
- PDP: `BuyContainer` → `Product:Actions` → `Product:Action:Wishlist` (`showText`, `size: sm`)

## Events

| Event | Payload | Direction |
|-------|---------|-----------|
| `ViewsTheme:Wishlist:Toggle` | `{ productId, source?, item?, currency? }` | Product action → owner |
| `ViewsTheme:Wishlist:Changed` | `{ ok, count, action, productId?, products?, error?, source? }` | Owner → hearts + badges + `GuestPage` |
| `ViewsTheme:Wishlist:Merged` | `{ count }` | Owner (`emitQueued` after successful guest merge) → `Wishlist:MergeHint` |

`action`: `load` | `add` | `remove` | `prune`.

Globals after each successful emit: `window.wishlistCount`, `window.wishlistProducts` (id map).

The owner reports [`add_to_wishlist` and `remove_from_wishlist`](analytics.md) after a successful guest or account mutation when analytics consent held throughout. The action supplies the item from the product box or the PDP. Loading, merging and pruning stay silent.

## Storage / HTTP

Same data as core widget; theme-owned JS only.

| Mode | Load | Add / remove |
|------|------|----------------|
| Guest | `localStorage` key `wishlist-{salesChannelId}` (core shape); `GuestPage` POSTs newest-first IDs (max 100) to `frontend.wishlist.guestPage.pagelet` and calls `pruneGuestIds(ids)` for IDs that no longer resolve | local only |
| Logged-in | `GET frontend.wishlist.product.list` | `POST frontend.wishlist.product.add` / `.remove` |
| Login + guest keys | `POST frontend.wishlist.product.merge` once, clear local, emit `ViewsTheme:Wishlist:Merged` (`{ count }`), then list | |

Guest + cookie consent: without `wishlist-enabled` cookie, owner emits `ViewsTheme:Cookie:Consent:Request` (`{ featureName, cookieName }`, handled by `Cookie:Bar`, see [cookie](cookie.md)) and does not mutate (first click only requests consent, like core). The bar also still handles the core `CookieConfiguration/requestConsent` event for core / third-party wishlist plugins. The cookie is read with `getCookie` from `@views-theme/modules/cookie/storage.js`.

## Product action

```twig
<twig:ViewsTheme:Product:Action:Wishlist
    :productId="product.id"
    appearance="circle"
/>
```

- Composes `ViewsTheme:Button` (single `vi_icon` via `icon` prop); no wrapper, no `data-add-to-wishlist`
- Props: `productId`, `showText`, `size`, `color`, `appearance` (`null` \| `circle`), `icon` (default `heart-bold`), `iconActive` (default `heart-fill`), `removeCard` (default `false`), `cva`
- Options `icons: { add, remove }` — JS `_sync` swaps the icon **name** class on the existing node (`icon-${name}` only, no pack suffix); also updates `aria-pressed` + title/label
- `removeCard`: when `true` (set by `Product:Box` for `layout="wishlist"`), a successful `remove` event for that `productId` removes its card from `Product:Listing:Results`; once no card remains, the page reloads (dropping the `p` query param if present) so the empty state renders
- Circle layout in co-located CSS; works with theme `icons.mode: css`

## Badge

No `data-wishlist-storage` / `data-wishlist-widget`. Listens to `Wishlist:Changed`; updates optional live region by `liveId`.

## Listing page

| Piece | Responsibility |
|-------|----------------|
| Page bridge | `storefront/page/wishlist/index.html.twig` — logged-in customers render core `wishlist-pagelet.html.twig`; guests mount `Wishlist:GuestPage` |
| `Wishlist:GuestPage` | Waits for `window.wishlistProducts` or `Wishlist:Changed` (`action: 'load'`), POSTs `{ productIds }` (newest first, max `limit` default 100) to `frontend.wishlist.guestPage.pagelet`, injects and mounts the response, and prunes unresolved IDs via `Wishlist.pruneGuestIds` |
| Listing bridge | `storefront/component/wishlist/listing.html.twig` — mounts `Wishlist:Listing`; passes core's `dataUrl` as `resultsUrl` for logged-in customers only (enabling XHR pagination without calling the login-only route on the guest pagelet) |
| `Wishlist:Listing` | Forwards props into `Product:Listing`; clears `actions`; overrides `Product:Listing:Results` `empty` (`vi_block`) with `Product:Listing:Empty` (`assets/illustration/wishlist_empty.svg` via `theme` asset package + copy) |

See [product-listing.md](product-listing.md) for the shared grid shell and [product-box.md](product-box.md) for Box wiring (`boxLayout` default `wishlist`).

## Known gaps

- Merge pagelet HTML into listing row is not handled (IDs merge only)

## Files

| Role | Path |
|------|------|
| Owner | `components/Wishlist.html.twig` + `Wishlist.js` |
| Guest page loader | `components/Wishlist/GuestPage.{html.twig,cva.twig,js}` |
| Merge hint | `components/Wishlist/MergeHint.{html.twig,cva.twig,js,css}` |
| Product toggle | `components/Product/Action/Wishlist.{html.twig,cva.twig,js,css}` |
| Header action | `components/Wishlist/Action.html.twig` + `Action.cva.twig` |
| Count pill | `components/Count.{html.twig,cva.twig,js}` |
| Listing shell | `components/Wishlist/Listing.html.twig` |
| Page bridge | `storefront/page/wishlist/index.html.twig` |
| Listing bridge | `storefront/component/wishlist/listing.html.twig` |
| Empty illustration | `app/storefront/src/assets/illustration/wishlist_empty.svg` |
