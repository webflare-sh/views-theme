---
name: migrating-views-theme-child
description: Use this skill when migrating a ViewsTheme child theme from 2.x to 3.0 — phrases like "upgrade ViewsTheme", "audit child theme overrides", "migrate CMS bridges" or "check compatibility with ViewsTheme 3.0".
---

# Migrate a ViewsTheme child theme to 3.0

## 1. Locate the installation

Find the shop root, child package and installed ViewsTheme source.
Read applicable instructions in each project.
Locate the parent's [upgrade guide](../../../UPGRADE-3.0.md).
If this skill was copied, use UPGRADE-3.0.md in the target parent checkout.
Identify who maintains compiled assets and which integrations are in scope.

## 2. Establish the baseline

Record PHP, Shopware, child and parent versions from installed packages and the lock.
The guide compares 2.2.2 with 3.0.0. Read intervening notes for older installations.
Capture inheritance order, channel settings, CMS layouts and existing overrides.
Save representative desktop and mobile screenshots where possible.
Check that both Shopware packages can resolve to ^6.7.16.
Preserve the previous code, lock, configuration and assets for rollback.

## 3. Inventory and audit

Run [audit patterns A–R](references/audit-patterns.md) from the child root.
Read every override even when no pattern matches.
Compare the installed and target parents with each child copy.
Trace dynamic template paths, decorators, arrays and omitted prop defaults.
Include authorized sibling integrations. Record missing sources.

## 4. Classify findings

Use the [migration checklist](references/migration-checklist.md) for all findings.
Give each a file:line, old assumption, target contract, action and verification.
Assign exactly one classification to each finding.

- **must change** for a confirmed incompatible call or override
- **behavior review** for changed output or interaction
- **configuration review** for a channel or CMS setting decision
- **already compatible** for a verified match
- **unresolved** for missing evidence or a blocked check

Group fixes by owner and resolve dependency blockers first.
Never run blind replacements, even for apparently unique identifiers.

## 5. Update dependencies and PHP

Follow guide steps 1–3. Update applicable child constraints to ^3.0.
Use the project's dependency workflow to resolve and update the lock.
Check constructor order, service arguments, nullable types and test factories.
Review price resolvers, field helpers and custom fragment controllers.
Validate the container and affected tests where available.

## 6. Port Twig and Storefront overrides

Follow steps 4–5. Start with registration, address formats and cart payloads.
Check wishlist, pagination, pricing, galleries and buy boxes.
Map each bridge to the component that renders the customized output.
Compare exposed blocks and parent() behavior before changing inheritance.
Preserve plugin fallback, slot context, form IDs and validation.
Review legal, accessibility and metadata overrides.

## 7. Port JavaScript, CSS and snippets

Use guide steps 6 and 8. Separate DOM listeners from theme bus consumers.
Trace capture order, cancelled submits and AJAX replacements.
Preserve component identities, analytics hooks, focus targets and consent.
Review CVA slots and selectors against rendered markup.
Check removed keys and translated output in every supported locale.

## 8. Review configuration

Use step 7 per sales channel. Separate plugin, CMS and core settings.
Record which defaults to keep and which previous behavior to restore.
Check saved slots as well as newly configured elements.
Flag decisions requiring shop input and continue independent work.

## 9. Verify deployment and behavior

Follow steps 9–10 within project permissions.
Under ViewsTheme rules leave all builds and compilation to people or deployment.
Record build evidence separately from source checks.
Run applicable tests and the checklist at both viewport sizes.
Compare screenshots, requests, errors and event counts against the baseline.
Mark unavailable checks unresolved and document rollback readiness.

## 10. Report

Summarize changed files, classification totals and outstanding decisions.
Attach the findings table with file:line evidence and verification results.
Identify untested channels, integrations and deployment steps.
Give a concrete next check for each unresolved risk.
