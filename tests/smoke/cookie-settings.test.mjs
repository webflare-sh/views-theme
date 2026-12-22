import assert from 'node:assert/strict'

import { component, escapeDialog, openDialog, smoke, visit } from './helpers/storefront.mjs'

async function reopen(page, bar) {
    const { linkHref } = JSON.parse(await bar.getAttribute('data-component-options'))
    const trigger = page.locator(`a[href="${linkHref}"]:visible, ${component('Cookie:Manager:Action')}:visible`).first()
    if (!await trigger.count()) {
        // The footer link is optional. Use the public event to bring back the settings button.
        await page.evaluate(() => document.dispatchEvent(new Event('showCookieBar')))
    }
    return openDialog(page, trigger, 'vi-cookie-drawer')
}

async function hasPreference(page) {
    const cookies = await page.context().cookies(page.url())
    return cookies.some(cookie => cookie.name === 'cookie-preference' && cookie.value === '1')
}

smoke('Cookie bar stacking, drawer focus and consent', async page => {
    await visit(page)
    const bar = page.locator(component('Cookie:Bar'))
    await bar.waitFor()
    assert.equal(await hasPreference(page), false)
    assert.ok(await bar.evaluate(el => {
        const rect = el.getBoundingClientRect()
        return Number(getComputedStyle(el).zIndex) > 0 && rect.width > 0 && rect.height > 0
            && rect.top >= 0 && rect.bottom <= innerHeight + 1
    }), 'Cookie bar should be stacked in the viewport')

    const configure = bar.locator(component('Cookie:Manager:Action'))
    await configure.click({ trial: true })
    const drawer = await openDialog(page, configure, 'vi-cookie-drawer')
    await escapeDialog(page, drawer, configure)

    await bar.locator('button[value="deny"]').click()
    await bar.waitFor({ state: 'hidden' })
    assert.ok(await hasPreference(page), 'Rejection should persist')

    await reopen(page, bar)
    const optional = drawer.locator('input[name="cookie"]:enabled')
    assert.equal(await optional.evaluateAll(inputs => inputs.filter(input => input.checked).length), 0)
    const all = drawer.locator('button[value="all"]')
    if (await all.count()) {
        await all.click()
    } else {
        for (const input of await drawer.locator('input[type="checkbox"]:enabled:visible').all()) {
            await input.check()
        }
        await drawer.locator('button[value="save"]').click()
    }
    await drawer.waitFor({ state: 'detached' })
    await page.reload()
    assert.ok(await hasPreference(page), 'Acceptance should persist')
    await reopen(page, bar)
    assert.ok(await optional.evaluateAll(inputs => inputs.every(input => input.checked)),
        'Reopened settings should reflect accepted options')
})
