import assert from 'node:assert/strict'

import { component, escapeDialog, openDialog, smoke } from './helpers/storefront.mjs'
import { findPage } from './helpers/catalog.mjs'

smoke('Cart drawer keyboard focus and fresh contents', async page => {
    const buy = page.locator(`${component('Product:Action:Buy')} button[type="submit"]:enabled:visible`).first()
    await findPage(page, 'product', () => buy.isVisible())

    const trigger = page.locator(`${component('Cart:Drawer:Action')}:visible`).first()
    const drawer = await openDialog(page, trigger, 'vi-cart-drawer')
    const items = drawer.locator(component('Cart:Items'))
    const lines = items.locator(component('LineItem:Remove'))
    await items.waitFor()
    const before = await lines.count()
    await escapeDialog(page, drawer, trigger)

    const { openOnActions } = JSON.parse(await trigger.getAttribute('data-component-options'))
    await buy.click()
    const badge = trigger.locator(component('Count'))
    await page.waitForFunction(({ badge, before }) => Number(badge.textContent) > before,
        { badge: await badge.elementHandle(), before })

    // Shops can open the drawer automatically after adding a product.
    if (openOnActions.includes('add')) {
        await items.waitFor()
        await page.keyboard.press('Escape')
        await drawer.waitFor({ state: 'detached' })
    }
    await openDialog(page, trigger, 'vi-cart-drawer')
    await items.waitFor()
    assert.ok(await lines.count() > before, 'Reopened cart should include the new line item')
    await lines.first().waitFor()
})
