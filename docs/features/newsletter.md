# Newsletter

Public subscribe form for guests and logged-in customers. The [footer](footer.md) and the [newsletter registration block](#newsletter-registration-block) both mount `Newsletter:Form`. The [core CMS newsletter form](cms.md#form-elements) adds an action selector and optional personal fields.

Logged-in account opt-in stays [`Account:Newsletter`](account.md) (`frontend.account.newsletter`). This form does not replace that switch.

## Newsletter registration block

In Shopping Experiences, add **Newsletter registration** from the `commerce` category. The `views-newsletter` block has one `content` slot with the matching element. All fields are optional. An empty configuration centers the subscription form in a rounded, tinted card.

| Field | Config key | Default | Behavior |
|-------|------------|---------|----------|
| Headline | `title` | `''` | Escaped `<h2>` with no fallback heading |
| Extended text | `text` | `''` | Rich text from `MtTextEditor`. The canvas shows plain text and the storefront applies `sw_sanitize` |
| Image | `media` | `null` | Select, replace or remove a public image. Only the media UUID is stored |
| Image position | `mediaPosition` | `right` | `left` or `right` from `lg`. The selector appears when an image is set |

`NewsletterCmsElementResolver` loads static media IDs into `NewsletterStruct` and tags resolved images with `MediaRoute::buildName()`. Missing, private, spatial and non-image media use the image-free layout. `NewsletterMediaSubscriber` protects references in slot translations during unused-media cleanup.

`Cms:Newsletter` keeps the copy, form and image in that order in the HTML. The [Grid](grid.md) adapts to the configured content.

- **With an image**, the card shows a full-width 16:10 crop above the copy and form below `lg`. From `lg` (1024px), the image fills the selected half of the card. The padded content sets the row height, including any validation messages. `Cms:MediaFrame` uses cover mode with lazy `sw_thumbnails` and translated alt and title.
- **Without an image**, the card stacks the copy above the form. From `lg`, the two columns are vertically centered.
- **Without a headline or text**, the form is centered within its available column and capped at 560px.

`Newsletter.css` exposes `--vi-cms-newsletter-tracking`, `--vi-cms-newsletter-text-max-w`, `--vi-cms-newsletter-form-max-w` and `--vi-cms-newsletter-media-ar`. The theme switches the media ratio to `auto` at `lg` so the image can stretch with the row.

Nests and override blocks include `intro`, `title`, `text`, `form` and `media`. The `content` nest wraps the copy and form. CVA also exposes `root`, `image` and `messages`. The `messages` slot uses `d-contents` so an empty alert container takes up no space.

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
