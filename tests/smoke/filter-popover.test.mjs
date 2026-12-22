import { component, escapeDialog, openDialog, smoke } from './helpers/storefront.mjs'
import { findPage } from './helpers/catalog.mjs'

async function waitForPanel(page, id, open) {
    await page.waitForFunction(({ id, open }) => {
        const panel = document.getElementById(id)
        if (!panel) return false
        const style = getComputedStyle(panel)
        const rect = panel.getBoundingClientRect()
        if (panel.hasAttribute('popover') && panel.matches(':popover-open') !== open) return false
        if (!open) return style.display === 'none' && !rect.width && !rect.height
        return style.visibility === 'visible' && Number(style.opacity) === 1
            && rect.width > 0 && rect.height > 0
    }, { id, open })
}

smoke('Listing filter visibility and dismissal', async (page, { width }) => {
    const mobile = width === 375
    const action = page.locator(`${component('Filter:Drawer:Action')}:visible`).first()
    const toggle = `${component('Filter:Group:Toggle')}:enabled`
    const popover = page.locator(`${toggle}[popovertarget]:visible`).first()
    await findPage(page, 'listing', async () => mobile
        ? await action.isVisible() && await page.locator(toggle).count()
        : popover.isVisible())

    for (const reducedMotion of ['no-preference', 'reduce']) {
        await page.emulateMedia({ reducedMotion })
        // Mobile uses stacked groups inside the filter drawer.
        const drawer = mobile && await openDialog(page, action, 'vi-filter-drawer')
        const button = drawer ? drawer.locator(toggle).first() : popover
        const id = await button.getAttribute('aria-controls')
        if (!drawer || await button.getAttribute('aria-expanded') === 'false') await button.click()
        await waitForPanel(page, id, true)
        if (drawer) {
            await button.click()
        } else {
            await page.keyboard.press('Escape')
        }
        await waitForPanel(page, id, false)
        if (drawer) await escapeDialog(page, drawer, action)
    }
})
