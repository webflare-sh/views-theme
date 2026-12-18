# `{% vi_block %}`

Forward a caller `<twig:block>` into a **nested** `<twig:…>` host (e.g. Grid). A `{% block foo %}` inside that host belongs to the inner component — callers of the outer one cannot fill it.

```twig
<twig:ViewsTheme:Grid columns="1-md:6" gap="sm">
    <twig:block name="content">
        {% vi_block prepend %}{% endvi_block %}
        {% vi_block accountType %}
            {# default Toggle / Select / company #}
        {% endvi_block %}
        {% vi_block append %}{% endvi_block %}
    </twig:block>
</twig:ViewsTheme:Grid>
```

```twig
<twig:ViewsTheme:Account:Form:Personal …>
    <twig:block name="accountType">…replaces the default…</twig:block>
    <twig:block name="append">…</twig:block>
</twig:ViewsTheme:Account:Form:Personal>
```

## Behaviour

| Caller | Result |
|--------|--------|
| no block | tag body (default) |
| `<twig:block name="NAME">…</twig:block>` | override |
| empty `<twig:block name="NAME"></twig:block>` | hide |

No `{{ parent() }}` — an override replaces the chunk. Nest attrs stay for chrome (`accountTypeSelect:label`).

Do **not** use `{% set x %}{% block %}{% endset %}` + `<twig:block>` capture/forward.

Keep `{% block %}` when the slot sits on **plain HTML** in that same component (`Form:Input:Group` `append`).

**One host deep only.** `vi_block` resolves the outer component's blocks from the `<twig:block>` of the **direct** nested host (Symfony `outerBlocks`). Inside a host that is itself inside another host (`Drawer` → `Drawer:Panel`, `Accordion:Item` → `Accordion:Panel`, `Tabs` → `Tabs:List`) it sees only blocks forwarded by the intermediate host. Fix the depth instead: fill a slot the outer host forwards (Drawer `content`, Tabs `tabs`), or put the `vi_block` around the inner host (`Cookie:Manager` `groups`, `Cookie:Manager:Group` `entries`). `Account:LoginRegister` fills the Tabs `tabs` slot, so its `tab_login` / `tab_register` sit one host deep.

For two hosts, forward the slot one level at a time. In `Checkout:Summary`, `Summary:Box` receives a sibling `<twig:block name="submit">` containing `{% vi_block submit %}` and the default button. Inside its `content`, `Form:Handler` renders `{% vi_block submit %}{% endvi_block %}` at the button position. This preserves an empty caller override.

Closer is `{% endvi_block %}` — not `{% endblock %}`. Symfony’s UX PreLexer treats `{% endblock %}` as the closer for `<twig:block>`.

## Storefront slots

Callers can replace or hide these slots with `<twig:block>`. The surrounding host stays mounted.

| Component | Forwarded slots |
|---|---|
| `Account:Convert` | `captcha`, `submit` |
| `Account:GuestAuth`, `Account:Recover`, `Account:ResetPassword` | `title` |
| `Account:Login` | `redirect`, `error`, `description`, `username`, `password`, `actions` |
| `Account:Register` | `personal`, `account`, `billing`, `shipping`, `captcha`, `footer`, `submit`. Replacing `footer` also replaces its submit button |
| `Account:Sidebar` | `greeting`, `logout` |
| `Address:Editor` | `hidden` (empty by default), `fields`, `hint`, `actions`, `back`, `submit` |
| `Page:Footer` | `services` in the bottom section |
| `Product:Configurator:Option` | `media` when media exists, `name` |
| `Cms:DescriptionReviews`, `Review:Form` | See [review layouts and form slots](../features/review.md) |

## Implementation

`src/Twig/ViBlockTokenParser.php` + `ViBlockNode.php`, registered on `ViUtilities`. Compiles to Symfony `outerBlocks`: if the resolved name is not the empty fallback, `yieldBlock`; else the tag body.

## Related

- [Twig overview](overview.md)
- [UX components — nested slots](../conventions/ux-components.md#nested-slots-props-and-single-content-owner)
- [Checkout register](../features/checkout-register.md)
