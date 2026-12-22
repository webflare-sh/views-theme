# Getting started

## Requirements

- Shopware 6.7.16+ (Core & Storefront)

## Installation

Place the plugin under `custom/static-plugins/ViewsTheme`, then install and activate:

```bash
bin/console plugin:install --activate ViewsTheme
```

If the plugin is already installed and you pulled new code:

```bash
bin/console plugin:refresh
bin/console plugin:update ViewsTheme
```

Upgrading from 1.x to 2.0 needs one-time steps before `plugin:refresh` (new package name and namespace): see [Upgrade to 2.0](../UPGRADE-2.0.md).

Before updating a 2.x shop, review the [3.0 upgrade guide](../UPGRADE-3.0.md) and audit overrides with the [child theme migration skill](../.agents/skills/migrating-views-theme-child/SKILL.md).

## Cloud Agent

Cursor Cloud Agents create this shop with `shopware-cli` at `/home/ubuntu/shopware` on host MariaDB and PHP 8.3, and link this repository at `custom/static-plugins/ViewsTheme`. The Shopware release is the minimum version that satisfies `shopware/core` and `shopware/storefront` in `composer.json` (currently `^6.7.16`), with a database and a generated demo catalog (categories, products, manufacturers, customers, orders, media, reviews). Composer reports published advisories for Shopware packages, so the installer sets `COMPOSER_NO_SECURITY_BLOCKING=1` for this project create. The Shopware Security plugin does not patch third-party libraries. Storefront: http://127.0.0.1:8000. Admin: http://127.0.0.1:8000/admin (`admin` / `shopware`). From the shop directory, `shopware-cli project console` runs `bin/console`. ViewsTheme is assigned to the storefront sales channel.

## Theme assignment

Assign **ViewsTheme** to the sales channel in the administration (Sales Channel → Theme), or via CLI if you use theme assignment tooling in your project.

## Tests

CI runs the JavaScript and PHP suites on pushes and pull requests to `master`. The JavaScript tests use Node.js 22 built-ins and need no dependency installation. The PHP suite uses PHPUnit 11.5 on PHP 8.4 with the Shopware extensions, including `intl`.

```bash
npm test
composer validate --no-check-version --no-plugins
composer install --no-interaction --no-plugins --no-progress
vendor/bin/phpunit --bootstrap vendor/autoload.php
```

The bootstrap override loads the standalone checkout's dependencies. Inside a Shopware project, omit it to use the project autoloader configured in `phpunit.xml.dist`. Neither suite needs a database or an asset build.

Component rendering tests share [ComponentRenderTestCase](../tests/Unit/Resources/views/components/Product/ComponentRenderTestCase.php). Pass entry template variables in `context` and values needed by nested components in `globals`. The cart and cookie drawer tests share a [focus fixture](../tests/js/helpers/drawer-focus-fixture.mjs) and keep their markup and responses in each suite.

[ChildThemeOverrideTest](../tests/Unit/Twig/ChildThemeOverrideTest.php) loads child fixtures ahead of the theme views to exercise nested slots and sibling CVA files. [ServicesXmlWiringTest](../tests/Unit/DependencyInjection/ServicesXmlWiringTest.php) checks explicit service definitions against constructor signatures without booting the Shopware container. It checks argument types when the referenced ID names an autoloadable class or interface.

### Chromium smoke tests

Use Node.js 22 and a running ViewsTheme storefront with the default Shopware cookie banner enabled. Set `STOREFRONT_URL` to the full storefront home URL, including any language prefix. Use a disposable session because the suite adds an item to the cart and changes consent.

```bash
npm install --no-save playwright
npx playwright install chromium
npm run test:smoke
```

The suite checks the cart drawer, listing filters, cookie settings, carousel controls and variant selection at 375×812 and 1280×800. It follows storefront links to find suitable pages. Desktop filters need a listing with the bar layout. Mobile uses the filter drawer. Both layouts run with normal and reduced motion.

| Optional variable | Purpose |
|---|---|
| `STOREFRONT_LISTING_PATH` | Choose a listing with filter groups and product links. |
| `STOREFRONT_PRODUCT_PATH` | Choose a purchasable product. A gallery with several slides can also supply the carousel check. |
| `STOREFRONT_VARIANT_PRODUCT_PATH` | Choose a product with an alternative radio or select option. |
| `STOREFRONT_BASIC_AUTH` | Supply HTTP Basic credentials separated by a colon. |
| `STOREFRONT_COOKIE` | Supply only access cookies as a raw Cookie header with semicolon-separated pairs. |
| `STOREFRONT_EXTRA_HEADERS` | Supply additional request headers as a JSON object of strings. |
| `PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH` | Choose a browser executable. If only `playwright-core` is installed and bundled Chromium is absent, the suite also searches `PATH` for Chromium or Chrome. |
| `SMOKE_HEADLESS` | Set to `false` to see the browser. Defaults to `true`. |

For a manual run, open **Actions → Storefront smoke → Run workflow** and enter `storefront_url`. Optionally set `listing_path` and `variant_product_path`. The workflow reads the three access variables above from repository secrets when configured. Only dispatch it against a trusted storefront. Push and pull request CI stays unchanged.

## Asset build

### SCSS / storefront JS

After SCSS or storefront JS changes:

```bash
# From the Shopware project root (typical storefront build)
bin/build-storefront.sh
# or
bin/console theme:compile
```

Compiled storefront JS for this theme is expected at:

`src/Resources/app/storefront/dist/storefront/js/views-theme/views-theme.js`

(see `theme.json` `script` entry). The path may be a **0-byte placeholder** in git until a successful storefront build — an empty file is not a working bundle.

## Configuration

Plugin settings live under **Extensions → My extensions → ViewsTheme → Configure**.

See [Configuration](configuration.md) for option names and defaults.

## Next steps

- [Architecture](architecture.md)
- [CSS class conventions](conventions/css-classes.md)
- [Variants grid](features/variants-grid.md)
- [Preferred delivery date](features/delivery-date.md)
