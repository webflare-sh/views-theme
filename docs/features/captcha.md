# Captcha

Theme-owned wrapper around Shopware's captcha APIs. It replaces the legacy `storefront/component/captcha/base.html.twig` include. Nothing changes in behaviour: it reads the same system config, posts the same request parameters, and keeps the DOM hooks the core captcha JS plugins bind to.

## Ownership

| Piece | Responsibility |
|-------|----------------|
| `Captcha` (class-backed) | View-model. `#[PostMount]` reads `core.basicInformation.activeCaptchasV2` (sales-channel aware, `SystemConfigService`) and maps every active entry to a `CaptchaEntry` (`type`, `component`, `slot`, `props`, `visible`) in config order. It also builds `captchaFormId` (`form-{formId}`; `formId` defaults to a random id, same as core) and `hidden`. Twig loops `captchas` and renders `{{ component(captcha.component, …) }}` — no per-type `if`s. Renders nothing when none is active. When no entry is visible (honeypot only) `hidden` is true and the root gets the CVA variant `hidden` (`d-none`), so it adds no gap to the parent flex column; the honeypot input stays in the form |
| `Captcha:Basic` | Basic image captcha: `data-basic-captcha` + options JSON, image / refresh / field ids, `Form:Input` named `BasicCaptcha::CAPTCHA_REQUEST_PARAMETER`, hidden `formId` input, refresh `Button` |
| `Captcha:Honeypot` | `HoneypotCaptcha::CAPTCHA_REQUEST_PARAMETER` input (`d-none`, `tabindex=-1`, `autocomplete=new-password`) in a wrapper carrying the parameter name as a class |
| `Captcha:GoogleReCaptchaV2` | `data-google-re-captcha-v2` + `siteKey` / `invisible`, hidden `_grecaptcha_v2` input, widget container, data-protection note (invisible and no V3), feedback |
| `Captcha:GoogleReCaptchaV3` | `data-google-re-captcha-v3` + `siteKey`, hidden `_grecaptcha_v3` input, data-protection note, feedback |
| `Captcha:Legacy` | Renders the theme component for a core captcha type (`honeypot`, `basicCaptcha`, `googleReCaptchaV2`, `googleReCaptchaV3`). Any other type renders nothing. See [Legacy fallback](#legacy-fallback) |

`Captcha` is class-backed; the children are anonymous and take their props (`formId`, `siteKey`, `invisible`, `protection`) from the entry. None has a `data-component` or theme JS. The core captcha PluginManager plugins (`BasicCaptchaPlugin`, `GoogleReCaptchaV2/V3Plugin`) still own the behaviour.

## Contract with the core plugins

These hooks are part of the core API, so they are hard-coded in the templates — not CVA — and must not be removed:

| Hook | Where |
|------|-------|
| `data-basic-captcha`, `data-basic-captcha-options` (`router`, `validate`, `captchaRefreshIconId`, `captchaImageId`, `basicCaptchaInputId`, `basicCaptchaFieldId`, `invalidFeedbackMessage`, `formId`, `preCheckRoute`) | `Captcha:Basic` root |
| `#{formId}-basic-captcha-content-image` / `-content-refresh-icon` / `-input` / `-field` | `Captcha:Basic`. The plugin fetches `frontend.captcha.basic-captcha.load` and replaces the **inner HTML** of the image element |
| hidden `formId` input | `Captcha:Basic` — the server matches it against the session |
| `data-google-re-captcha-v2` / `-v3` + `-options` | root |
| `.grecaptcha-v2-input` / `.grecaptcha-v2-container` / `.grecaptcha_v3-input`, `data-validation="grecaptcha"`, `data-validate-hidden` | child elements |
| `[data-captcha-consent-message]` (`hidden` by default, `error.VIOLATION::RECAPTCHA_COOKIE_REQUIRED`) | inside the reCAPTCHA `feedback` slot; `Form:Handler` shows it when the cookie consent for reCAPTCHA is missing |

`Form:Handler` cooperates with these plugins (hidden captcha inputs, cancelled submits, `removeLoader`, consent gate): see [Form:Handler](form-input.md#formhandler). Theme forms keep their field error text visually hidden by design; the consent message is the exception, since it is the only hint what to do.

Unknown keys (captchas added by plugins) map to `Captcha:Legacy`. It renders nothing for those types: there is no Storefront template include. Adding a theme-owned type is one `match` arm in `Captcha::entry()` plus a child component.

## Callers

| Caller | Notes |
|--------|-------|
| `Account:Register` | `captcha` nest (`vi_attrs('captcha')`); the Register CVA gives it the section padding |
| `Account:Convert` | `<twig:ViewsTheme:Captcha />` |
| `Cms:Form` | Slot-specific form ID and the [shared AJAX flow](newsletter.md#captcha). `Captcha:GoogleReCaptchaV2` styles the widget’s error state. |
| `Newsletter:Form` | `:formId="id"` (footer newsletter row) — the JSON POST override keys off `[data-basic-captcha]` / `[data-google-re-captcha-*]`, see [newsletter](newsletter.md#captcha) |

## Legacy fallback

`Captcha:Legacy` props are `type` and `formId` (default `form-{random}`). For the four core types it renders the theme component, reading the reCAPTCHA site key, the invisible flag and the data-protection note from the same `activeCaptchasV2` config the core templates used:

| `type` | Renders |
|--------|---------|
| `honeypot` | `Captcha:Honeypot` |
| `basicCaptcha` | `Captcha:Basic` |
| `googleReCaptchaV2` | `Captcha:GoogleReCaptchaV2` (`protection` when invisible and reCAPTCHA v3 is off) |
| `googleReCaptchaV3` | `Captcha:GoogleReCaptchaV3` |

`Captcha` does not send those four types here; it mounts the child directly. Any other `type` renders nothing. A plugin captcha on a theme form (`Account:Register`, `Account:Convert`, `Newsletter:Form`, `Cms:Form`) stays invisible until `Captcha::entry()` maps it to a theme component. The reCAPTCHA consent message from #184 stays inside the feedback slot.

## Related

- [Checkout register](checkout-register.md)
- [Newsletter](newsletter.md)
- [Form input](form-input.md)
