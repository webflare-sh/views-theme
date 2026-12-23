# ViewsTheme

A Shopware 6.7 storefront theme focused on high-fidelity ecommerce UI design.

## Requirements

- Shopware 6.7.16 or later in the 6.7 series (Core & Storefront; UX Twig components, Meteor Admin App)

## Installation

Place the plugin in `custom/static-plugins/ViewsTheme`. From the Shopware project root, register the package with Composer before refreshing and installing the plugin.

```bash
composer config repositories.views-theme \
  '{"type":"path","url":"custom/static-plugins/ViewsTheme","options":{"symlink":true}}'
composer require webflare/views-theme:@dev --no-interaction --no-scripts
bin/console plugin:refresh
bin/console plugin:install --activate --skip-asset-build ViewsTheme
```

Full setup (theme assignment, asset build): [docs/getting-started.md](docs/getting-started.md).

## Changelog

- [English](CHANGELOG.md)
- [Deutsch](CHANGELOG_de-DE.md)

## Upgrade guides

- [1.x to 2.0](UPGRADE-2.0.md) (package `fyrst/views-theme` → `webflare/views-theme`, namespace `Fyrst` → `Webflare`)
- Upgrading from 2.x? Review [the 3.0 migration guide](UPGRADE-3.0.md) before updating child theme overrides and plugin settings.

## Documentation

| Topic | Link |
|-------|------|
| Docs index | [docs/README.md](docs/README.md) |
| Hard rules (checklist) | [docs/conventions/hard-rules.md](docs/conventions/hard-rules.md) |
| Architecture | [docs/architecture.md](docs/architecture.md) |
| Configuration / design tokens | [docs/configuration.md](docs/configuration.md) |
| UX Twig components | [docs/conventions/ux-components.md](docs/conventions/ux-components.md) |
| Child themes and plugins | [Extending ViewsTheme](docs/extending.md) |
| CSS class API | [docs/conventions/css-classes.md](docs/conventions/css-classes.md) |
| JavaScript selectors | [docs/conventions/javascript.md](docs/conventions/javascript.md) |
| Twig extensions | [docs/twig/overview.md](docs/twig/overview.md) |
| Variants grid | [docs/features/variants-grid.md](docs/features/variants-grid.md) |
| Preferred delivery date | [docs/features/delivery-date.md](docs/features/delivery-date.md) |

## Features (summary)

- [**CMS slider**](docs/features/slider.md) — responsive banner images, semantic headings, per-slide links and optional autoplay.
- **Variants grid** — paginated multi-variant add-to-cart on the PDP (plugin config).
- **Preferred delivery date** — optional date picker on checkout confirm, stored as an order custom field.
- **UX Twig components** — `<twig:ViewsTheme:…>` with props, CVA, and attributes.
- **Icons** — `vi_icon` for inline SVG / CSS icons.

## License

ViewsTheme uses the [MIT License](LICENSE). See [third-party licenses](THIRD-PARTY-LICENSES.md) for bundled fonts, icons and flags.
