# `vi_icon`

Twig function that renders icon markup. Implemented in `src/Twig/ViIcon.php`.

## Function signature

```twig
{{ vi_icon(name) }}
{{ vi_icon(name, options) }}
```

| Argument | Type | Description |
|----------|------|-------------|
| `name` | `string` | Icon file name without `.svg` |
| `options` | `array` | Optional rendering options (merged over theme defaults) |

### Defaults

When `options` is omitted, null, or empty, `pack` and `mode` are taken from the active theme’s `theme.json` → `icons` (via `ThemeParametersResolver`). Explicit option keys always win.

Hard fallbacks if no theme is available: `pack = 'default'`, `mode = 'svg'`.

ViewsTheme ships `theme.json` with `mode: 'css'` and `pack: 'bold'`, so bare `{{ vi_icon('cart') }}` uses CSS mode (bold pack) in the storefront.

### Options

| Key | Type | Default | Description |
|-----|------|---------|-------------|
| `pack` | `string` | theme / `'default'` | Icon pack folder under assets |
| `mode` | `string` | theme / `'svg'` | `'svg'` (inline SVG) or `'css'` (empty span with classes) |
| `class` | `string\|string[]` | — | Extra CSS classes appended to the root element (`span` or `svg`) |
| `ariaHidden` | `bool` | `true` | Adds `aria-hidden="true"` on the root element (both modes) |
| `ariaLabel` | `string\|null` | `null` | Optional `aria-label` on the root element (both modes) |
| `attr` | `array` | — | Extra HTML attributes merged onto the root element (`span` or `svg`). Prefer `class` for classes; `attr.class` is merged into the same class list |

## Modes

Root attributes (`class`, `ariaHidden`, `ariaLabel`, `attr`) apply the same way in both modes — on `<svg>` or `<span>`.

### `svg`

When `mode` is `svg`, loads `src/Resources/app/storefront/src/assets/icon/{pack}/{name}.svg`, injects classes and attributes on the `<svg>` root, and returns safe HTML markup. Primary storefront path is **CSS mode** (below); SVG packs are optional / dist-oriented unless source SVGs are present.

Classes: `icon icon-{name}` plus any `class` option values.

```twig
{{ vi_icon('cart') }}
{{ vi_icon('heart', { pack: 'default', mode: 'svg', ariaHidden: false, ariaLabel: 'Wishlist' }) }}
{{ vi_icon('search', { mode: 'svg', attr: { focusable: 'false' } }) }}
{{ vi_icon('heart', { mode: 'svg', class: 'vi-alert__icon' }) }}
```

If the SVG file is missing, the function returns empty markup (no exception).

### `css`

Renders a `<span>` with icon classes (no SVG body). Stylesheets are built via `npm run build:icons` → `assets/css/icons/{pack}.css` and linked from `meta.html.twig` when theme `icons.mode` is `css`.

- Pack `default`: `class="icon icon-{name}"`
- Other packs (e.g. `bold`): `class="icon icon-{name}-{pack}"`
- Same root attrs as SVG: `class`, `ariaHidden`, `ariaLabel`, `attr`

```twig
{{ vi_icon('arrow-right') }}
{{ vi_icon('arrow-right', { mode: 'css' }) }}
{{ vi_icon('x', { class: 'foo bar' }) }}
{{ vi_icon('cart', { class: ['vi-btn__icon', 'is-active'] }) }}
{{ vi_icon('star-fill', { class: 'vi-review-rating__star', attr: { 'aria-hidden': 'true' } }) }}
```

## Asset path

| Mode | Path |
|------|------|
| `css` (shipped) | `src/Resources/app/storefront/src/assets/css/icons/{pack}.css` (built) |
| `svg` | `src/Resources/app/storefront/src/assets/icon/{pack}/{name}.svg` (when present) |

Theme assets are registered via `theme.json` (`asset`: `app/storefront/src/assets`).

## Core icons

The theme icon styles in `_icon.scss` intentionally target only `span.icon:empty` (`vi_icon` in CSS mode) and `svg.icon` (SVG mode). Both use `--icon-size` and `--icon-color`. Only the empty span uses the `--svg` mask.

Use `{{ vi_icon('check') }}` for the ViewsTheme icon. `{% sw_icon %}` expects a Shopware core icon name. For example, `{% sw_icon 'checkmark' %}` renders `span.icon > svg` and keeps the core icon styles.

The Shopware pack has no `check` icon, so `{% sw_icon 'check' %}` renders a span containing only whitespace. The span does not match `span.icon:empty`, preventing missing core icons without `--svg` from appearing as filled squares.

## Related

- [Twig overview](overview.md)
- [Configuration](../configuration.md) (`theme.json` icons)
- [Component conventions](../conventions/components.md)
