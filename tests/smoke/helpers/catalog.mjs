import assert from 'node:assert/strict'
import { component, visit } from './storefront.mjs'

const paths = {
    listing: 'STOREFRONT_LISTING_PATH',
    product: 'STOREFRONT_PRODUCT_PATH',
    variant: 'STOREFRONT_VARIANT_PRODUCT_PATH',
    carousel: 'STOREFRONT_PRODUCT_PATH',
}

async function links(page, selector) {
    return page.locator(selector).evaluateAll(anchors => [...new Set(anchors
        .filter(a => a.origin === location.origin && a.href !== location.href && !a.hash)
        .map(a => a.href))])
}

async function productLinks(page, target) {
    const box = component('Product:Box')
    const urls = await links(page, `${box} a[href]`)
    if (target !== 'variant') return urls

    // Product families often offer a detail link instead of a direct buy form.
    const preferred = await links(page, `${box}:not(:has(${component('Product:Action:Buy')})) a[href]`)
    return [...new Set([...preferred, ...urls])]
}

async function* catalog(page, target) {
    const override = process.env[paths[target]]
    if (override && target !== 'carousel') {
        yield override
        return
    }

    if (target === 'carousel') {
        if (override) yield override
        if (process.env.STOREFRONT_VARIANT_PRODUCT_PATH) yield process.env.STOREFRONT_VARIANT_PRODUCT_PATH
    }

    yield process.env.STOREFRONT_URL
    const listing = process.env.STOREFRONT_LISTING_PATH
    const listings = listing ? [listing] : await links(page,
        `${component('Navigation:Bar')} a[href], ${component('Cms:CategoriesOverview')} a[href]`)
    if (target === 'listing') {
        yield* listings.slice(0, 8)
        return
    }

    const visited = new Set()
    const remaining = new Set()
    for (const category of [null, ...listings.slice(0, 8)]) {
        if (category) yield category
        const urls = await productLinks(page, target)
        const fresh = urls.filter(url => !visited.has(url))
        for (const url of fresh.slice(0, 6)) {
            visited.add(url)
            yield url
            if (visited.size >= 24) return
        }
        for (const url of fresh.slice(6)) remaining.add(url)
    }
    yield* [...remaining].filter(url => !visited.has(url)).slice(0, 24 - visited.size)
}

export async function findPage(page, target, matches) {
    for await (const path of catalog(page, target)) {
        await visit(page, path)
        const result = await matches()
        if (!result) continue

        const bar = page.locator(component('Cookie:Bar'))
        if (await bar.count()) {
            await bar.locator('button[value="deny"]').click()
            await bar.waitFor({ state: 'hidden' })
        }
        return result
    }
    assert.fail(`No suitable ${target} found. Check the catalog or set ${paths[target]}.`)
}
