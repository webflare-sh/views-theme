# Child migration checklist

## Findings

Use one row per finding. Record the sales channel for configuration differences.
Use **must change**, **behavior review**, **configuration review**, **already compatible** or **unresolved**.

| Child file:line | Classification | 2.x assumption | 3.0 contract and source | Correction or decision | Verification and result |
|---|---|---|---|---|---|

## Dependencies and PHP

- [ ] Record installed versions, lock file, inheritance order and rollback snapshot.
- [ ] Resolve both Shopware packages and the parent constraint. Check PHP compatibility.
- [ ] Check BuyContainer injection, nullable properties, price data, form helpers, controller responses and container wiring.

## Twig and bridges

- [ ] Check registration names, company branches, address segments, slots and validation paths.
- [ ] Inspect reorder, cart grid, item actions, wishlist root, empty slot and pagination owner.
- [ ] Compare price slots, delivery, review targets, variant context, icons and gallery media.
- [ ] Map the fourteen new bridges and five inheritance changes. Verify both listing extensions.
- [ ] Check form and buy-box bridges separately, including custom types and slot context.
- [ ] Check captcha mapping, violation messages, skip targets, error pages and legal blocks.

## JavaScript and CSS

- [ ] Trace native events and bus payloads through cancellation, replacement and teardown.
- [ ] Inspect AJAX forms, captcha callbacks, checkout link identity, analytics selectors and consent.
- [ ] Check image fit, nested panels, focus, hidden feedback and reduced motion.

## Configuration and snippets

- [ ] Record old and intended values for every setting in step 7 of the guide per channel and CMS slot.
- [ ] Remove obsolete keys and check translations from step 8 in each locale.

## Build and compile

- [ ] Confirm plugin refresh, update and cache clearing. Check feature flags.
- [ ] Record storefront build and theme compilation results from deployment. Follow local restrictions.
- [ ] Confirm the previous package, configuration and assets can be restored together.

## Runtime verification

Repeat at 1280px or wider and at 375px. Record failures and untested cases.

- [ ] **Registration** private/business, checkout, customer group, invalid VAT, separate shipping, failed submission.
- [ ] **Addresses** default and customized country formats, required states, ZIP patterns, edit failures and address manager.
- [ ] **Cart** promotions, nested items, digital quantity, non-stackable removal, tax status, cart errors, disabled automatic drawer opening.
- [ ] **Checkout** comment lifetime, payment editing, shipping selection, finish page and legal notices.
- [ ] **Orders** reorder availability, tracking, document formats, downloads and historical currency.
- [ ] **Wishlist** guest loading, pruning, login merge, minimal header, last-card removal and account pagination.
- [ ] **Products** list/regulation/from/tiered pricing, tax notes, SKU, review activation, closeout products, GARAN eligibility and CMS variant switching.
- [ ] **Gallery** fullscreen on/off, placeholder, video titles and fullscreen AJAX.
- [ ] **CMS** all fourteen element types, five existing bridges, plugin elements, sidebar context, image display modes and consent-gated embeds.
- [ ] **Forms** contact, newsletter subscription/unsubscription, revocation, captcha types, consent denial, validation failures and repeated submission.
- [ ] **Accessibility** keyboard-only navigation, skip links, nested accordions, drawer focus restoration, Escape and reduced-motion popovers.
- [ ] **SEO** social-image fallback, valid JSON-LD and duplicate structured-data checks.
- [ ] **Analytics** one add-to-cart event per submission, removal, checkout after AJAX, payment/shipping, purchase and consent behavior.
- [ ] **Fallback pages** 404, maintenance with and without CMS content, core icons.
- [ ] **Regression** no browser console errors, unexpected network failures, missing Twig blocks or service-container errors.
