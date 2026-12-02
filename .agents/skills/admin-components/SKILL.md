---
name: admin-components
description: General conventions and architecture rules for ViewsTheme Shopware Administration Vue 3 components in src/Resources/app/meteor-app/. Use whenever creating, refactoring, styling, or reviewing Meteor Admin App components, configuration views, tabs, subcomponents, or admin CSS variables.
---

# Admin components (Meteor App)

General ruleset for all Vue 3 + TypeScript components under `src/Resources/app/meteor-app/src/` (`@shopware-ag/meteor-admin-sdk`, `@shopware-ag/meteor-component-library`, `@shopware-ag/meteor-icon-kit`, `vue-i18n`).

Also follow project-wide workflow rules in [hard-rules.md](../../../docs/conventions/hard-rules.md) and [agent-workflow.md](../../../docs/conventions/agent-workflow.md) (**never run asset/theme/JS builds**, surgical edits only, update relevant `docs/` pages).

## 1. Directory & file organization

- Give each admin feature or CMS element its own directory (e.g. `src/cms/<feature>/`).
- **Never repeat the directory name as a filename prefix.** The folder already namespaces its files: use concise role-based names (`Config.vue`, `Element.vue`, `Preview.vue`, `types.ts`) rather than prefixing every file with the feature name.
- **Group related concerns into dedicated subfolders.** When a view has multiple supporting parts (such as a configuration view with tabs and nested subcomponents), place all of them inside a dedicated subfolder (e.g. `config/`) rather than flattening them into the feature root.
- **Decompose by responsibility:** split repeating items, collapsible sections, and distinct interactive clusters (such as action toolbars or individual tab panels) into dedicated, single-purpose `.vue` components instead of growing monolithic templates.

## 2. Tabbed views architecture

- **Never** wire tabs with hardcoded `v-if` / `v-else` template branches or ternary switchers.
- **Drive tabs from a single typed map or registry** that acts as the sole source of truth for tab keys, translation label keys, panel components, and prop factories:
  - Derive the tab key union directly from the map (`keyof typeof TABS`) rather than duplicating string unions.
  - Derive the tab bar items array with **only** `{ name, label }` so reactive form/config changes do not recreate `items` and trigger unnecessary resize recalculations in `MtTabs`.
  - Validate tab-change events with a type guard against the map (`name in TABS`).
  - Pass a static default tab key to `default-item` and render the active panel dynamically via `<KeepAlive><component :is="..." v-bind="..." /></KeepAlive>` so tab-local UI state survives switching tabs.

## 3. Vue 3, TypeScript & SDK data flow

- **Strict one-way data flow:** never mutate props inside child components. Emit immutable updated payloads (e.g. `update:<prop>`) or semantic intent events so the owning parent persists changes in one place.
- **Co-locate shared contracts:** keep shared interfaces, defaults, ID helpers, and payload normalizers in a dedicated `types.ts` module within the feature folder.
- **Entity schema typing:** declare Shopware entity shapes used with `data.repository(...)` in `src/env.d.ts` (aligned with Shopware 6.7 schemas) and pull that ambient module into feature type modules via a side-effect-free `import type {}` so IDE TypeScript servers resolve repository types reliably.
- **SDK lifecycle:** pair `location.startAutoResizer()` in `onMounted` with `location.stopAutoResizer()` and `data.subscribe(...)` cleanup in `onBeforeUnmount`. Always strip Vue reactivity (plain clone) before passing objects to `data.update(...)`.
- **Translations:** route every user-visible string and `aria-label` through `t(...)` from `src/i18n.ts` and keep `snippet/en-GB.json` and `snippet/de-DE.json` in sync.

## 4. CSS variables & styling (critical)

- **No absolute/hardcoded values:** never write raw length units (`px`, `rem`, `em`), raw hex colors, or raw font weights in `<style scoped>`, inline `:style`, or component size props.
- **No inline style objects:** replace `:style="{ ... }"` overrides with scoped classes backed by CSS variables.
- **Prefix:** prefix all custom admin component CSS classes with **`wf-*`** (never `vi-*`) and CSS variables with **`--wf-*`**.
- **Semantic, structure-matching names:** name variables after the component and its internal structure (`--wf-<component>-<part>-<property>`). Omit feature-specific abbreviations on reusable or self-contained subcomponents so their styling tokens stay portable.
- **Prioritize Shopware Admin / Meteor tokens as fallbacks:** always initialize properties with `prop: var(--wf-<semantic-name>, var(--<meteor-token>))`. Look up existing tokens in `node_modules/@shopware-ag/meteor-tokens/deliverables/` (hoisted from the `src/Resources/app/meteor-app` npm workspace; `foundation/primitives.css` and `administration/light.css`) before falling back to anything else:
  - **Spacing, dimensions, border widths:** `--scale-size-*` (`0`, `1`, `2`, `4`, `6`, `8`, `10`, `12`, `14`, `16`, `20`, `24`, `32`, `40`, `48`, …)
  - **Border radii:** `--border-radius-*` (`none`, `2xs`, `xs`, `s`, `m`, `l`, `button`, `card`, `round`, …)
  - **Typography:** `--font-family-*`, `--font-size-*`, `--font-weight-*`, `--font-line-height-*`
  - **Colors:** `--color-text-*`, `--color-background-*`, `--color-border-*`, `--color-icon-*`, `--color-interaction-*`, `--color-elevation-*`
- **Init once, assign on variants:** declare `prop: var(--wf-..., fallback)` once on the base rule — never assign defaults on the base selector. State and modifier selectors (`&.is--open`, `&.is--active`, `&:focus-visible`, modifier classes) override appearance by **assigning** `--wf-*` variables rather than re-declaring CSS properties.
- **Icon sizing:** pass CSS variables (`var(--wf-..., var(--scale-size-...))`) to `MtIcon`'s `size` prop instead of pixel literals.
- **Shared base primitives (`src/styles/base.css`):** reuse the global `wf-*` primitives (`.wf-stack`, `.wf-tab-panel`, `.wf-row`, `.wf-field`, `.wf-loading`, `.wf-button-reset`, `.wf-surface`, `.wf-wireframe-media`, `.wf-wireframe-line`, `.wf-carousel-grid`) and override via their `--wf-*` custom properties in `<style scoped>` rather than duplicating flex/grid/border/reset rules across components. When nesting `.wf-stack` or `.wf-row`, assign `--wf-stack-gap` / `--wf-row-gap` explicitly on each nested container so parent values do not leak downward.
- **Logical spacing properties:** use `padding-block`, `padding-inline`, `padding-block-start`, `margin-block-start`, etc. when sides differ so each spacing slot maps cleanly to a single CSS variable.

## 5. Verification

Before finishing any admin component change:

1. Verify no hardcoded length units, `vi-` classes, or `--vi-` variables exist under `src/Resources/app/meteor-app/src/`:
   ```bash
   grep -rnE '[0-9](px|rem|em)\b' src/Resources/app/meteor-app/src/ --include="*.vue" --include="*.css"
   grep -rnE '(--vi-|\bvi-)' src/Resources/app/meteor-app/src/
   ```
2. Run TypeScript / Vue typechecking (never run a build step):
   ```bash
   cd src/Resources/app/meteor-app && npm run typecheck
   ```
3. Update the matching feature doc under `docs/features/` when configuration or behavior changes.
