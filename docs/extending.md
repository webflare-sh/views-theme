# Extending ViewsTheme

How to customize ViewsTheme from a **child theme** or a **shop plugin**.

Three Storefront integration points are intentionally not mirrored. See [Limits](#limits).

This page is a guide. The topic pages under `docs/` stay the **source of truth** for APIs and rules — follow the links instead of copying rule text here. Confirm nest names, props, and events on the matching [feature page](README.md#features) and in the component under `src/Resources/views/components/`.

PHP, Composer, and service IDs use the `Webflare\ViewsTheme` namespace (`webflare/views-theme`). See [Upgrade to 2.0](../UPGRADE-2.0.md) if you still have older class names in a child theme or plugin.

Before updating a 2.x shop, review the [3.0 upgrade guide](../UPGRADE-3.0.md) and audit your overrides.

## Public API and semantic versioning

After 3.0.0, patch releases fix defects and minor releases may add compatible extension points. Breaking changes to the public API require a major release. Release candidates can still change, so check the [changelog](../CHANGELOG.md) before updating.

Rely on documented component props, slots and nested attributes, Twig helpers, theme tokens, configuration keys and public events with their payloads. Treat other markup, utility classes, private JavaScript methods, module paths, service constructors and internal request formats as implementation details. These can change within a major version.

## Choose a technique

Prefer the earliest row that covers the change:

| Prefer | When | Details |
|--------|------|---------|
| 1. Compose `<twig:ViewsTheme:…>` | You need existing UI with different props or a thin wrapper | [Compose](#compose-parent-components) |
| 2. Style via `class` / `slot:class` / `:cva` | Layout, utilities, or CVA variants | [Style overrides](#style-overrides) |
| 3. Theme tokens / `theme.json` / Sass | Colors, fonts, Bootstrap variables, `--vi-*` chrome | [Design tokens](#design-tokens-and-theme-config) |
| 4. Nest attributes (`X:prop`) | Chrome on an overridable child (label, size, icon) | [Nested chrome](#override-nested-chrome) |
| 5. `<twig:block>` / `{% vi_block %}` | Replace a markup chunk (no `parent()`) | [Blocks](#replace-chunks-with-blocks) |
| 6. Storefront `sw_extends` / thin bridge | Wire an existing include, or add a thin storefront bridge that only mounts a UX component at an include choke-point | [Storefront templates](#storefront-templates-and-sw_extends) |
| 7. Twig component events | Swap which component or template renders, or inject/adjust props at every call site | [Twig component events](#twig-component-events) |
| 8. Co-located `ShopwareComponent` | New or changed client behavior | [JavaScript](#javascript) |
| 9. Subscribers, page extensions, hooks, services | Server data or XHR | [Backend](#backend-extension-points) |

Do not copy a parent component tree into the child or plugin and edit the copy. Do not edit `vendor/webflare/views-theme` or `custom/static-plugins/ViewsTheme` unless the change belongs in the parent theme itself.

## Compose parent components

ViewsTheme UI is Shopware UX Twig components in the **`ViewsTheme`** namespace. Call them with HTML tags and props — [UX components](conventions/ux-components.md):

```twig
<twig:ViewsTheme:Alert type="info" content="Hello" />
<twig:ViewsTheme:QuantityInput quantity="1" size="sm" />
```

The tag maps to a PascalCase path under `src/Resources/views/components/`. For example `Alert.html.twig` is `ViewsTheme:Alert`, and `Product/Box/Actions.html.twig` is `ViewsTheme:Product:Box:Actions`.

In a child theme or plugin, put **new** UI under that package's own `src/Resources/views/components/` and compose the parent tags instead of forking their templates:

```twig
{# child: src/Resources/views/components/Notice.html.twig → ChildTheme:Notice #}
{% props content = null, cva = {} %}
{% do vi_define_cva(cva) %}

<twig:ViewsTheme:Alert
    class="{{ vi_class('root') }}"
    type="info"
    :content="content"
/>
```

Props, `{% props %}` defaults, and class-backed view-models are defined in [UX components — Props](conventions/ux-components.md#props) and [class components](conventions/ux-components.md#class-components-php-backed). CVA and nest wiring: [`vi_define_cva` / `vi_class`](twig/vi-cva.md), [`vi_define_attrs` / `vi_attrs`](twig/vi-attrs.md).

Inside a `<twig:…>` tag, use `<twig:block name="…">` for named blocks — not `{% block %}` ([nested components](conventions/ux-components.md#nested-components-symfony-ux)).

## Style overrides

Full API: [CSS class API](conventions/css-classes.md) and [`vi_define_cva` / `vi_class`](twig/vi-cva.md).

### CVA, `class`, and `slot:class`

| Need | Mechanism |
|------|-----------|
| Extra classes on the root | `class="…"` on the component tag |
| Extra classes on a named slot | `slot:class="…"` |
| Override default CVA config | `:cva="{ … }"` — deep-merged into the component defaults (sibling `Name.cva.twig` or inline map) |

```twig
<twig:ViewsTheme:Alert
    type="info"
    content="Hello"
    class="mb-3"
    content:class="fw-bold"
/>
```

`:cva` deep-merges `variants`, `compoundVariants`, and `defaultVariants`. If the override includes a slot `base` (including a string coerced to `{ base }`, or `base: ''`), that `base` **replaces** the slot's class list and `class` / `slot:class` extras for that slot are not appended. Slots without a caller `base` still append extras. Details: [class consumption](twig/vi-cva.md#class-consumption).

```twig
{# Replaces the root base; does not append class extras on root #}
<twig:ViewsTheme:Alert
    type="info"
    content="Hello"
    :cva="{
        root: { base: 'vi-alert d-flex align-items-start gap-3 p-4' },
    }"
/>
```

What belongs in CVA versus component CSS (utilities and prop variants first; tokens only for tracks, areas, and px with no utility): [CVA vs CSS](conventions/css-classes.md#cva-vs-component-css-critical). Never put `class` or `slot:class` inside `.defaults({…})` — [Attributes](conventions/ux-components.md#attributes).

### Design tokens and theme config

Two config surfaces, both documented in [Configuration](configuration.md):

- **Plugin config** (`ViewsTheme.config.*`) — Settings → Extensions → Views Theme.
- **Theme config** (`src/Resources/theme.json`) — Theme Manager fields and compile.

Theme fields with `custom.css: true` are printed as `:root` custom properties (`--header-bg`, `--footer-bg`, `--page-logo`). The compiled theme supplies `--primary`, `--body-font-family` and `--spacing-*`. Component chrome uses `--vi-{component}-{prop}` (and a few shared geometry tokens such as `--vi-max-w`). Init-once / assign-on-variant and naming: [CSS custom properties](conventions/css-classes.md#css-custom-properties-critical) and [token naming](conventions/css-classes.md#token-naming).

A child theme can assign tokens from its own SCSS so component rules pick them up:

```scss
.vi-language-action,
.vi-currency-action {
  --vi-max-w: min(100vw - 40px, 256px);
}
```

To override Bootstrap / ViewsTheme Sass variables, list a child `overrides.scss` **before** `@ViewsTheme`. ViewsTheme's `!default` assignments then keep the child values — [Sass variables for child themes](configuration.md#sass-variables-for-child-themes):

```json
"style": [
  "app/storefront/src/scss/overrides.scss",
  "@ViewsTheme",
  "app/storefront/src/scss/base.scss"
]
```

```scss
// child theme: app/storefront/src/scss/overrides.scss
$btn-border-radius: var(--border-radius-pill);
$input-border-radius: var(--border-radius-pill);
```

### Length units

Theme-owned component CSS and token fallbacks use **`px` only** for lengths (`rem` / `em` are not allowed). Bootstrap utility classes are fine. See [Length units](conventions/css-classes.md#length-units-critical).

## Override nested chrome

When a parent exposes an overridable child nest, override that child's props from the outside. Do not add parallel chrome props (`buyLabel`, …) on the parent — [leaf API](conventions/ux-components.md#no-parallel-chrome-props-leaf-api).

| Syntax | Role |
|--------|------|
| `X:prop="…"` | Literal / string attribute on nest `X` |
| `:X:prop="expr"` | Twig expression on nest `X` |
| `X:nested:prop` / `:X:nested:prop` | Deeper nest (for example button chrome on Buy) |

Nest names are a **parent convention** (not automatic across layers). Read them on the feature page or in the parent's `vi_define_attrs([…])` list.

`ViewsTheme:Account:Login` forwards nests `username` and `password` to `ViewsTheme:Form:Input`:

```twig
<twig:ViewsTheme:Account:Login
    :username:label="false"
    username:placeholder="{{ 'account.loginMailLabel'|trans|sw_sanitize }}"
    username:size="lg"
/>
```

`ViewsTheme:Product:Box:Actions` forwards nest `buy` to `ViewsTheme:Product:Action:Buy`, which itself has button chrome:

```twig
<twig:ViewsTheme:Product:Box:Actions
    :product="product"
    :buy:button:label="true"
    buy:button:label="{{ 'custom.add'|trans }}"
/>
```

The parent must spread `vi_attrs('X').defaults({…})` onto the child, or the outer `X:prop` keys never merge — [`vi_define_attrs`](twig/vi-attrs.md).

## Replace chunks with blocks

Use blocks when you need to replace **markup**, not a scalar prop.

- `{% block name %}` on **plain HTML** in the same component (for example `Form:Input:Group` `append`).
- `<twig:block name="…">` to fill a block on a `<twig:…>` host you are calling.
- [`{% vi_block %}`](twig/vi-block.md) to **forward** a caller block into a *nested* host. A `{% block foo %}` inside that inner host belongs to the inner component — callers of the outer one cannot fill it.

An override **replaces** the chunk. There is no `{{ parent() }}`. An empty `<twig:block name="NAME"></twig:block>` hides the default.

`ViewsTheme:Account:Form:Personal` forwards `prepend`, `accountType`, `salutation`, `title`, `name`, `birthday`, `append`, and `company` through `{% vi_block %}` into a nested `ViewsTheme:Grid`:

```twig
<twig:ViewsTheme:Account:Form:Personal …>
    <twig:block name="accountType">…replaces the default…</twig:block>
    <twig:block name="append">…</twig:block>
</twig:ViewsTheme:Account:Form:Personal>
```

**One host deep only.** `vi_block` reads the outer component's blocks from the direct nested host. Inside a host that is itself inside another host it always renders its default — put the `vi_block` one level deeper, or fill a slot the outer host already forwards. Closer is `{% endvi_block %}`, not `{% endblock %}`. See [`{% vi_block %}`](twig/vi-block.md) and [nested slots](conventions/ux-components.md#nested-slots-props-and-single-content-owner).

Do not mix `{% block %}` with `<twig:block>` for the same name, and do not capture/forward with `{% set x %}{% block %}{% endset %}`.

## Storefront templates and `sw_extends`

New UI belongs under `src/Resources/views/components/`, not under `views/storefront/` — [scope rules](conventions/ux-components.md#scope-rules), [component templates](conventions/components.md).

**Edit** an existing storefront template only when it is already the include that must mount a component. A **thin storefront bridge** is also allowed, in ViewsTheme and in child themes or plugins alike: a new file under `views/storefront/` that only mounts a UX component at an include choke-point, with no markup or logic beyond that mount, and only when core has no theme override yet ([Architecture — thin bridges](architecture.md#twig)). Documented bridges include the product box, buy widget, listing, wishlist page and listing, pagination, sorting, breadcrumb, reviews, gallery, carousel, CMS layout, cart page, checkout finish, footer, and cookie permission.

ViewsTheme's product-card bridge is the usual shape:

```twig
{# src/Resources/views/storefront/component/product/card/box.html.twig #}
{% sw_extends '@Storefront/storefront/component/product/card/box.html.twig' %}

{% block component_product_box_include %}
    {% if product %}
        {% set boxLayout = layout|default('default') %}
        {% if boxLayout is empty or boxLayout is same as('standard') %}
            {% set boxLayout = 'default' %}
        {% endif %}

        <twig:ViewsTheme:Product:Box
            :product="product"
            :layout="boxLayout"
            :referrerCategoryId="referrerCategoryId|default(null)"
        />
    {% endif %}
{% endblock %}
```

Prefer a UX component that composes `<twig:ViewsTheme:…>` over a keepsake `sw_extends` shell under `components/`.

## Twig component events

Shopware 6.7 ships `symfony/ux-twig-component` `~2.35.0`. That package dispatches these lifecycle events (there are no others in 2.35):

| Event | When | Typical use |
|-------|------|-------------|
| `PreCreateForRenderEvent` | Start of render, before the component is created and mounted | Swap which component is rendered, or short-circuit with your own HTML |
| `PreMountEvent` | Before props are mounted | Adjust or inject props (`getData()` / `setData()`) |
| `PostMountEvent` | After props are mounted, before render | Tweak leftover data or the mounted object |
| `PreRenderEvent` | After mount, before the Twig template runs | Swap the template (`setTemplate()`) or Twig variables |
| `PostRenderEvent` | After the template has rendered | After-render hooks |

Use these from a child theme or plugin when you need a **global** change at every call site — including ViewsTheme components composed inside other ViewsTheme components. Prefer compose, CVA, nest attributes, or blocks when the change is local to one call site. Prefer a [thin storefront bridge](#storefront-templates-and-sw_extends) when you only need to mount a component at a Storefront include. Events are the better fit when many call sites must change at once, or when the decision lives in PHP.

Match on the component name first (`ViewsTheme:Alert`, `ViewsTheme:Product:Box`, …) and keep the listener cheap. `PreCreateForRenderEvent::setRenderedString()` stops further listeners on that event. Use `getInputProps()` (not the deprecated `getProps()`).

### Swap the component that renders

`PreCreateForRenderEvent` has no `setName()`. To render a different component, render it yourself and short-circuit. Pass the original input props through. Target a **different** name than the one you matched, or the listener will recurse.

```php
<?php

declare(strict_types=1);

namespace MyChildTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\UX\TwigComponent\ComponentRendererInterface;
use Symfony\UX\TwigComponent\Event\PreCreateForRenderEvent;

final class ComponentOverrideSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ComponentRendererInterface $renderer,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        // Higher priority runs first. setRenderedString() stops later listeners.
        return [
            PreCreateForRenderEvent::class => ['onPreCreateForRender', 10],
        ];
    }

    public function onPreCreateForRender(PreCreateForRenderEvent $event): void
    {
        if ('ViewsTheme:Alert' !== $event->getName()) {
            return;
        }

        $event->setRenderedString(
            $this->renderer->createAndRender('MyChildTheme:Alert', $event->getInputProps())
        );
    }
}
```

To keep the original component object and only change the template, listen to `PreRenderEvent` instead:

```php
use Symfony\UX\TwigComponent\Event\PreRenderEvent;

public function onPreRender(PreRenderEvent $event): void
{
    if ('ViewsTheme:Alert' !== $event->getMetadata()->getName()) {
        return;
    }

    $event->setTemplate('@MyChildTheme/components/Alert.html.twig');
}
```

The replacement template must accept the same variables as the original. If you need a different composition tree, use the `PreCreateForRenderEvent` approach above.

### Adjust props before mount

```php
<?php

declare(strict_types=1);

namespace MyChildTheme\Subscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\UX\TwigComponent\Event\PreMountEvent;

final class ComponentPropsSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            PreMountEvent::class => 'onPreMount',
        ];
    }

    public function onPreMount(PreMountEvent $event): void
    {
        if ('ViewsTheme:Alert' !== $event->getMetadata()?->getName()) {
            return;
        }

        $data = $event->getData();
        $data['type'] ??= 'neutral';
        $event->setData($data);
    }
}
```

`PreMountEvent` runs before the component's own `#[PreMount]` methods. After hydration, `PostMountEvent` can still change leftover data or, for a class component, the object from `getComponent()`.

### Service registration

Register the classes as event subscribers in the child theme or plugin `services.xml`. If the file already has `<defaults autowire="true" autoconfigure="true"/>`, implementing `EventSubscriberInterface` is enough. Otherwise tag them explicitly:

```xml
<services>
    <service id="MyChildTheme\Subscriber\ComponentOverrideSubscriber">
        <argument type="service" id="Symfony\UX\TwigComponent\ComponentRendererInterface"/>
        <tag name="kernel.event_subscriber"/>
    </service>
    <service id="MyChildTheme\Subscriber\ComponentPropsSubscriber">
        <tag name="kernel.event_subscriber"/>
    </service>
</services>
```

`#[AsEventListener]` also works on Shopware 6.7 (Symfony 7). For an override that must win over another plugin, give it a **higher** priority so it runs first and can `setRenderedString()`. Use a lower priority if you only want to run when nobody else short-circuited the event.

## JavaScript

Interactive roots use `data-component="ViewsTheme:…"` and a co-located `Name.js` that extends global `ShopwareComponent`. Shopware loads them through the import map — no `PluginManager.register`. See [JavaScript conventions](conventions/javascript.md).

| Rule | Detail |
|------|--------|
| Identity | `data-component` only — never CSS classes as selectors, never `data-ref` / `data-vi` |
| File | Every `data-component` must have co-located `Name.js` or the import map fails |
| `init()` | Required on every `ShopwareComponent` class, even if empty |
| Options | `data-component-options` (JSON) |
| Child → parent | `Shopware.callMethod(name, method, …)` |
| Lifecycle | `Shopware.emit` / `emitQueued` + `on` / `off` (always `off` in `destroy()`) |
| Event names | PascalCase segments, for example `ViewsTheme:Drawer:Open` |

Extend existing behavior by listening to the documented events or calling the public methods on the feature page (for example `ViewsTheme:Cart:Changed`, `callMethod('ViewsTheme:Search:Action', 'open', …)`). Do not invent DOM `CustomEvent` wiring between components.

New interactive UI in a child theme uses the **child** namespace and a co-located script:

```twig
<div
    {{ attributes }}
    class="{{ vi_class('root') }}"
    data-component="ChildTheme:Notice"
></div>
```

```js
/** @extends {ShopwareComponent} */
export default class Notice extends window.ShopwareComponent {
    init() {}

    destroy() {
        // Shopware.off(…) for anything this component subscribed to
    }
}
```

Lazy-loaded shells (drawers, search overlay, gallery fullscreen, address modal, cookie manager) must remount fresh markup on every open and unmount on close — [lazy-loaded shells](conventions/javascript.md#lazy-loaded-shells-critical).

Shared helpers live under `@views-theme/modules/…`. Import rules and the layer table are in [Module layers](conventions/javascript.md#module-layers).

## Backend extension points

Only the surfaces in [Architecture](architecture.md). For swapping a UX component or adjusting its props, use [Twig component events](#twig-component-events). Do not reimplement cart, navigation, search, or listing domain logic — load through core loaders / services (prefer interfaces), then map to component props.

| Surface | Where | Typical use |
|---------|-------|-------------|
| Subscribers | [Subscribers](architecture.md#subscribers) | `ProductPageLoadedEvent`, checkout page events, `StorefrontRenderEvent`, review request normalization |
| Page extensions | [Page extensions](architecture.md#page-extensions) | `page.extensions.viewsTheme.variantsGrid`, `deliveryDate`, `shippingPrices` |
| Storefront routes | [Storefront routes](architecture.md#storefront-routes) | New theme routes under `/vi/…`, generated with `path('frontend.views-theme.*')` — no new `/widgets/…`, no hardcoded JS paths |
| HTTP cache | [HTTP cache](architecture.md#http-cache-_httpcache) | Every new `GET` `/vi/…` route decides `_httpCache` explicitly |
| XHR render | [UX XHR](architecture.md#ux-xhr-component-responses-critical) | `AbstractComponentController::renderComponent()` — never a raw `createAndRender` `Response` |
| App hooks | [Theme XHR — data + App hooks](architecture.md#theme-xhr-controllers-data-app-hooks) | After the core loader, fire the matching `*LoadedHook` when core defines one for that DTO |
| Services | [Services](architecture.md#services-srcservice) | Decorate or reuse listed services (`ProductListingGateway`, `ComponentHtmlRenderer`, …) |

If a child theme or plugin references ViewsTheme PHP classes or service IDs, use `Webflare\ViewsTheme\…` — [Upgrade to 2.0](../UPGRADE-2.0.md).

## Child themes

Child-theme structure is plugin routing. UI, CSS, and JS still follow the parent topic pages above.

- Confirm the child bundle / UX namespace from the child's plugin class or `theme.json`.
- Put new UI in the child's `src/Resources/views/components/` as `<twig:{ChildBundle}:…>` (for example `<twig:ChildTheme:Notice>`).
- Compose parent components with `<twig:ViewsTheme:…>`. Do not copy parent component trees into the child.
- A [thin storefront bridge](#storefront-templates-and-sw_extends) is allowed under the same rule as in ViewsTheme: a new file under `views/storefront/` that only mounts a UX component at an include choke-point, with no markup or logic beyond that. Otherwise do not add storefront files.
- Symfony UX Twig Component event subscribers are allowed — [Twig component events](#twig-component-events).
- Interactive JS is a co-located `ShopwareComponent` with `data-component="{ChildBundle}:…"`.
- Never edit the vendor parent (`vendor/webflare/views-theme`) or a linked `custom/static-plugins/ViewsTheme` unless the task is a parent-theme change.
- Same CVA, `px`, and surgical-edit rules as the parent docs. See [Getting started](getting-started.md) for build instructions.

## Limits

ViewsTheme replaces some Storefront surfaces with its own components. These three are not compatibility shims. A plugin that needs them uses a ViewsTheme override, a component slot, or the theme's own config and cart events.

### Nested core Storefront blocks

Storefront bridges replace the outer block with a theme component and do not call `parent()` or forward the inner Storefront blocks. Examples: `buy_widget`, `cms-element-image-gallery`, `listing`, and `cms-block-*`. A plugin that hooks an inner block of those templates does not render. Override the theme component, or fill a slot the component already exposes (`{% vi_block %}`, `<twig:block>`).

### Core `sw-*` theme config keys

`theme.json` does not duplicate `sw-color-*`, `sw-font-*`, or `sw-logo-*`. Theme fields are the semantic names (`primary`, `body-bg`, `font-family-base`, `page-logo`, and so on). Read the theme field with `theme_config('primary')` or use `var(--primary)` in CSS. The breakpoint fields retain the `sw-breakpoint-*` names. Favicon and the apple-touch icon stay on the Storefront logo fields; see [SEO](features/seo.md) and [Configuration](configuration.md).

### Third-party `[data-add-to-cart]` forms

The theme cart is `Cart` plus the cart drawer. It does not render `data-off-canvas-cart` or `data-cart-widget`. Core `AddToCartPlugin` posts only when it can open `OffCanvasCart` (or, when offcanvas-after-add is off, when it posts itself and refreshes `CartWidget`). A third-party form that relies on that pair does not open the theme drawer.

Theme buy forms emit `ViewsTheme:Cart:Add`. For confirmed, consented events, listen on `document` for [`ViewsTheme:Analytics:Event`](features/analytics.md#public-event). The payload is a copy of the public event parameters.

## Related

- [Google Analytics](features/analytics.md)
- [UX Twig components](conventions/ux-components.md)
- [CSS class API](conventions/css-classes.md)
- [Component templates](conventions/components.md)
- [JavaScript](conventions/javascript.md)
- [Architecture](architecture.md) ([Subscribers](architecture.md#subscribers))
- [Configuration](configuration.md)
- [Twig extensions](twig/overview.md)
- [Hard rules](conventions/hard-rules.md)
- [CMS inheritance](features/cms.md) and [component migration](../UPGRADE-3.0.md#5-move-storefront-overrides-to-theme-components)
- [Upgrade to 2.0](../UPGRADE-2.0.md)
