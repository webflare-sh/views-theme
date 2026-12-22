import assert from 'node:assert/strict'

import { component, smoke } from './helpers/storefront.mjs'
import { findPage } from './helpers/catalog.mjs'

async function findTrack(page) {
    for (const carousel of await page.locator(`${component('Carousel')}:visible`).all()) {
        const track = carousel.locator(':scope > [id$="-track"]')
        const scrollable = await track.evaluate(el => el.children.length > 1 && el.scrollWidth > el.clientWidth + 1)
        if (!scrollable) continue
        const controls = await carousel.locator(component('Carousel:Control')).count()
            ? carousel.locator(component('Carousel:Control'))
            : carousel.locator('..').locator(component('Gallery:Control'))
        if (await controls.count() === 2) return { track, controls }
    }
}

async function move(page, track, controls, direction) {
    const before = await track.evaluate(el => el.scrollLeft)
    await controls.and(page.locator(`[data-component-options*='"${direction}"']`)).click()
    await page.waitForFunction(async ({ el, before }) => {
        const position = el.scrollLeft
        if (Math.abs(position - before) < 2 || el.hasAttribute('data-moving')) return false
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)))
        return el.scrollLeft === position
    }, { el: await track.elementHandle(), before })
}

smoke('Responsive carousel geometry and controls', async page => {
    const { track, controls } = await findPage(page, 'carousel', () => findTrack(page))
    await track.hover()
    const first = track.locator(component('Carousel:Item')).first()
    for (const locator of [track, first]) {
        const box = await locator.boundingBox()
        assert.ok(box?.width > 0 && box.height > 0, 'Carousel track and slides need real dimensions')
    }
    await move(page, track, controls, 'next')
    await move(page, track, controls, 'prev')
})

smoke('Variant selection loads the chosen product', async page => {
    const form = page.locator(`${component('Product:Configurator')}:visible`).first()
    const label = form.locator('input[type="radio"]:enabled:not(:checked) + label:not(:has(small))').first()
    const option = form.locator('select:enabled option:enabled:not(:checked):not([title])').first()
    await findPage(page, 'variant', async () => await label.isVisible() || await option.count())

    const previous = page.url()
    const { elementId } = JSON.parse(await form.getAttribute('data-component-options'))
    const original = elementId && await form.elementHandle()
    const radio = await label.isVisible()
    const { group, value } = radio
        ? await label.evaluate(el => ({ group: el.control.name, value: el.control.value }))
        : await option.evaluate(el => ({ group: el.closest('select').name, value: el.value }))
    if (radio) {
        await label.click()
    } else {
        await option.locator('..').selectOption(value)
    }

    if (original) {
        await page.waitForFunction(el => !el.isConnected, original)
    } else {
        await page.waitForURL(url => url.href !== previous)
    }
    await form.and(page.locator('[aria-busy="false"]')).waitFor()
    const { selected } = JSON.parse(await form.getAttribute('data-component-options'))
    assert.equal(selected[group], value, 'The new page should render the requested option')
})
