# Address format

Country-aware address line renderer (`ViewsTheme:Address:Format`). Class view-model that formats a `CustomerAddressEntity` or `OrderAddressEntity` according to the country's translated `addressFormat`, with fallback to Shopware core's default format (`CountryDefinition::DEFAULT_ADDRESS_FORMAT`).

Consumed by [`Address`](address.md) (which forwards all field blocks via `{% vi_block %}`). Display consumers (`Address:List`, `Address:Item`, `Checkout:Addresses`, `Address:Manager:Item`, `Address:Manager:Item:Hero`) render through `Address`.

## Props

| Prop | Default | Notes |
|------|---------|-------|
| `address` | `null` | `CustomerAddressEntity` or `OrderAddressEntity`. Empty `lines` when `null` |
| `cva` | `{}` | Root `vi-address-format`; `line` slot with `first` variant |

## Format resolution

`#[PostMount]` resolves the format array (list of line rows) from `address.country`:

1. `country.getTranslation('addressFormat')` when it is a non-empty list.
2. `country.getAddressFormat()` when it is a non-empty list.
3. `CountryDefinition::DEFAULT_ADDRESS_FORMAT` otherwise (or when `country` is `null`).

## Supported keys

| Key | Block | Source |
|-----|-------|--------|
| `address/salutation` | `salutation` | `salutation.translated.displayName` (fallback `displayName`); omitted when `salutationKey === 'not_specified'` |
| `address/title` | `title` | `address.title` |
| `address/first_name` | `firstName` | `address.firstName` |
| `address/last_name` | `lastName` | `address.lastName` |
| `address/company` | `company` | `address.company` |
| `address/department` | `department` | `address.department` |
| `address/street` | `street` | `address.street` + `additionalAddressLine1` (`additionalLine1`) + `additionalAddressLine2` (`additionalLine2`) |
| `address/zipcode` | `zipcode` | `address.zipcode` |
| `address/city` | `city` | `address.city` |
| `address/country_state` | `countryState` | `countryState.translated.name` (fallback `name`) |
| `address/country` | `country` | `country.translated.name` (fallback `name`) |
| `address/phone_number` | `phone` | `address.phoneNumber` |
| `symbol/comma` | — | `,` |
| `symbol/dash` | — | `-` |
| `symbol/tilde` | — | `~` |

## Rendering rules

Each non-empty format row becomes one `<span class="vi-address-format__line …">`. PHP reproduces core's line formatting rules:

- **Empty fields drop out** — values are trimmed; `not_specified` salutation is treated as empty.
- **Dash and tilde (`-`, `~`)** — dropped at line edges (start or end of a row) and when adjacent to an empty field.
- **Comma spacing** — `,` (and `.`) attach directly to the preceding segment without a leading space and add a trailing space unless the preceding segment already ends with `,` / `.` or it is the last segment. Other tokens receive a single leading space after a non-empty predecessor. Leading prefix on the first segment and trailing suffix on the last segment are stripped.
- **Empty lines skipped** — rows that produce no segments are omitted.
- **Country state line break** — `countryState` renders `{{ segment.value }}<br>` like core.
- **Street with additional lines** — `street` renders `segment.value`, followed by `<br>` + `additionalLine1` and `<br>` + `additionalLine2` when non-empty. If `street` is empty but an additional line is non-empty, the segment still renders.

## Unknown keys

Unknown keys (for example custom placeholders added by plugins in country address formats) are silently skipped and treated as empty.

To render a custom key, a child theme overrides `Address/Format.html.twig` (or a plugin decorates the `Address:Format` component class). Core's snippet templates are never used.

## Blocks and segment variables

Field blocks: `salutation`, `title`, `firstName`, `lastName`, `company`, `department`, `street`, `additionalLine1`, `additionalLine2`, `zipcode`, `city`, `countryState`, `country`, `phone`.

Inside a block override, the current `segment` map is in scope:

| Variable | Availability | Meaning |
|----------|--------------|---------|
| `segment.value` | All field blocks | Trimmed field text |
| `segment.additionalLine1` | `street` / `additionalLine1` | Trimmed `additionalAddressLine1` (may be `''`) |
| `segment.additionalLine2` | `street` / `additionalLine2` | Trimmed `additionalAddressLine2` (may be `''`) |

### Override example

```twig
<twig:ViewsTheme:Address:Format :address="address">
    <twig:block name="phone">
        <a href="tel:{{ segment.value }}">{{ segment.value }}</a>
    </twig:block>
    <twig:block name="street">
        {{ segment.value }}
        {% if segment.additionalLine1 is not empty %}
            <br><span class="text-muted">{{ segment.additionalLine1 }}</span>
        {% endif %}
        {% if segment.additionalLine2 is not empty %}
            <br><span class="text-muted">{{ segment.additionalLine2 }}</span>
        {% endif %}
    </twig:block>
</twig:ViewsTheme:Address:Format>
```

The same field blocks work on `<twig:ViewsTheme:Address>` because `Address` forwards them via `{% vi_block %}`.

## CVA slots

| Slot | Default | Variants |
|------|---------|----------|
| `root` | `vi-address-format d-flex flex-column` | — |
| `line` | `vi-address-format__line d-block` | `first`: `true` → `fw-semibold text-body`, `false` → `fs-6 text-muted` |

Nest attributes: `line:*` (`vi_define_attrs(['line'])`).

## Files

`components/Address/Format.{php,html.twig,cva.twig}`

## Related

- [Address](address.md)
- [Address manager](address-manager.md)
- [Extending ViewsTheme](../extending.md)
- [`{% vi_block %}`](../twig/vi-block.md)
