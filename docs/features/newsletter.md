# Newsletter

Public subscribe form for guests and logged-in customers. The [footer](footer.md) and the [newsletter registration block](#newsletter-registration-block) both mount `Newsletter:Form`. The [core CMS newsletter form](cms.md#form-elements) adds an action selector and optional personal fields.

Logged-in account opt-in stays [`Account:Newsletter`](account.md) (`frontend.account.newsletter`). This form does not replace that switch.

## Newsletter registration block

In Shopping Experiences, add **Newsletter registration** from the `commerce` category. The `views-newsletter` block has one `content` slot with the matching element. All fields are optional. An empty configuration centers the subscription form on the theme’s primary color.

| Field | Config key | Default | Behavior |
|-------|------------|---------|----------|
| Headline | `title` | `''` | Escaped `<h2>` with no fallback heading |
| Extended text | `text` | `''` | The canvas shows up to three lines of plain text by default. The storefront renders the full text with Shopware’s standard `sw_sanitize` filter |
| Background image | `media` | `null` | Upload, select, replace or remove a decorative image with the shared [image field](cms.md#image-field). Only the media UUID is stored |
| Background color | `backgroundColor` | `''` | Choose an opaque color with `MtColorpicker`. Clear it to restore the theme’s primary color. A resolved image takes precedence |

`Cms:Newsletter` uses a rounded, bordered card with a neutral `bg-body-tertiary` surface. The headline uses `text-body` and the extended copy uses `text-body-secondary`. **Only the form panel receives the photo or background color.** The canvas and both picker previews show the same separation.

Below `lg` (1024px), the form panel sits directly below the intro. From `lg`, the [Grid](grid.md) stretches two equal columns to the same height with no gap. Both columns center their contents vertically with `p-6 p-lg-8 p-xl-9` padding. Copy, captcha and feedback determine the height. With no headline or visible text, the panel spans the full card and centers the form at a maximum width of 560px.

`NewsletterCmsElementResolver` loads static media IDs into `NewsletterStruct` and tags resolved images with `MediaRoute::buildName()`. The editor shares `cms/shared/MediaField.vue` and public image validation with [Feature items](feature-items.md) and [Slider](slider.md). During unused-media cleanup, `CmsMediaSubscriber` checks `media.value` in newsletter slot translations, `items.value[*].mediaId` in feature items and the three viewport image IDs in each slide. Each translation must match the slot version.

- **Photo** — Lazy `sw_thumbnails` with `sizes="100vw"` covers the panel behind a dark gradient and white form text. The media layer has `aria-hidden="true"` and the image has empty alt text. Keep essential information in the copy.
- **Custom color** — Missing, private, spatial and non-image media fall back to the configured color. The newsletter and [Slider](slider.md#viewports-and-images) share the color picker. The newsletter accepts static `#RGB` or `#RRGGBB` values and chooses black or white text using relative luminance. The storefront emits both colors in a scoped style targeting `[data-cms-element-id="…"] .vi-cms-newsletter__panel` for a validated slot ID.
- **Theme default** — Empty or invalid colors fall back to `var(--primary)`. Sass derives the contrasting foreground in `--vi-cms-newsletter-on-primary`. The editor uses a Meteor brand color to represent the storefront default.

`Newsletter:Form` sits directly on the panel above the media layer. Labels, required markers, privacy text and underlined links inherit the panel foreground. The email input uses the body surface and text colors. The submit button uses the panel foreground for its fill and the panel background for its lettering. On a photo it has black lettering on white. A divider separates it from the input.

The `--vi-cms-newsletter-` tokens are `bg`, `text-color`, `on-primary`, `scrim`, `tracking`, `text-max-w` and `form-max-w`.

Nests and override blocks include `intro`, `title`, `text`, `panel`, `media` and `form`. The `content` nest targets the Grid. CVA also exposes `root`, `image`, `privacyLink` and `messages`. The `messages` slot uses `d-contents` so an empty alert container takes up no space.

`ViewsTheme.config.footerNewsletterActive` controls only the footer row (default on). Each form has its own IDs, captcha, submission and messages. The block inherits the form's default privacy behavior.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Newsletter:Form` | Email, privacy, captcha, submit. Owns the JSON POST |
| `Newsletter:Form:Messages` | Renders the route's `{ type, alert }` list as `ViewsTheme:Alert` |
| `Newsletter:Form:Messages:Sample` | Hidden `<template>` per alert type, cloned by Messages |
| `Form:Handler` | Constraint validation + submit loading (`preventNative`) |
| `Form:Input:Group` | Email field; submit `Button` in `append` |
| `Privacy:Note` | Privacy notice with the core newsletter wording (no terms of service, like the core CMS newsletter form): `contact.privacyNoticeTextModal` with a checkbox, `contact.privacyNoticeInformation` without. Passes `requiresTermsOfService: false`, so the legal guarantee notice stays off. The checkbox follows `core.loginRegistration.requireDataProtectionCheckbox`, like core. Unique id. Rendered only when `privacyNote` is true (default) |
| `Captcha` | Theme-owned captcha wrapper — [captcha.md](captcha.md) |

Do **not** mount core `data-form-cms-handler` / `data-form-ajax-submit` / `FormCmsHandler`.

## Composition

```
Newsletter:Form
├─ Newsletter:Form:Messages
│    └─ Newsletter:Form:Messages:Sample × success | info | warning | danger
└─ Form:Handler  (preventNative, POST frontend.form.newsletter.register.handle)
     ├─ hidden option=subscribe
     ├─ Form:Input:Group (email)
     │    └─ Button (append)
     ├─ Captcha
     └─ Privacy:Note  (when privacyNote, default true)
```

`privacyNote` (default `true`) gates the `Privacy:Note` call inside `{% vi_block privacy %}`. `:privacyNote="false"` skips the component. The `privacy` nest, `privacyId`, and CVA stay in place.

Nests: `messages`, `form`, `email`, `privacy`, `submit`.

## Route

`POST /form/newsletter` (`frontend.form.newsletter.register.handle`) is `XmlHttpRequest` and `_captcha`. A navigation POST returns JSON, not a storefront page. `Newsletter:Form` sends `FormData` with `X-Requested-With: XMLHttpRequest`.

The controller reads `option=subscribe` (`FormController::SUBSCRIBE`) and sets `storefrontUrl` itself. The JSON body is a list of `{ type, alert }`. Success `alert` is plain text. Danger, info, and rate-limit `alert` values are HTML from core `alert.html.twig`. Messages keeps the text (list items when the HTML has them) and clones a theme `Alert`. It does not insert the core alert markup.

Reset the fields only when every item is `type: success` (same rule as core `FormCmsHandler`). A persisted subscribe also returns an info alert, so the email stays filled and both alerts show.

## Captcha

Basic captcha and Google reCAPTCHA call `form.submit()` after their token check. That native call does not fire `submit` again, and those plugins only hand off to a PluginManager form plugin (`FormCmsHandler`, or any plugin with `sendAjaxFormSubmit`). Theme components are not PluginManager plugins, so there is no hook to take over. The `shared/ajax-form.js` base for `Newsletter:Form` and `Cms:Form` replaces **this form instance's** `submit` so that call stays on the JSON route, and restores it in `destroy()`. This is the only such override in the theme; keep it scoped to the form element.

After every response (success, violation or failure) the component dispatches `onFormResponse` on the form, like core `FormCmsHandler`. The reCAPTCHA plugins listen for it and reset the widget and token, because a sent token is consumed even when the server rejects the request.

When one of those widgets is in the form (`data-basic-captcha`, `data-google-re-captcha-v2`, `data-google-re-captcha-v3`), the component does not post from `ViewsTheme:Form:Handler:Submit`. It posts from the replaced `submit()`. Honeypot does not take over submit, so that case posts from the handler event.

## Related

- [Account pages](account.md) (`Account:Newsletter`)
- [Form input](form-input.md) (`Form:Handler`, `Form:Input:Group`)
- [Footer](footer.md)
