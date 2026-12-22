import { afterEach, beforeEach, describe, it } from 'node:test'
import { setImmediate } from 'node:timers/promises'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../helpers/dom.mjs'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

function line(id, quantity, price = 3) {
    return {
        id,
        quantity,
        good: true,
        label: 'Tee',
        price: { unitPrice: price },
        payload: { productNumber: 'SKU-' + id, options: [{ option: 'M' }], manufacturerName: 'Brand', categoryNames: ['Tops'] },
    }
}

describe('Cart', () => {
    let cart, analytics, requests, posts, snapshots, changed

    beforeEach(async () => {
        installDom()
        analytics = setupAnalytics()
        requests = []
        posts = []
        snapshots = []
        changed = []
        const listeners = new Map()
        window.Shopware = {
            on(name, handler) { listeners.set(name, handler) },
            off(name) { listeners.delete(name) },
            emit(name, payload) { return listeners.get(name)?.(payload) },
            emitQueued(name, payload) {
                changed.push({ name, ...payload })
                queueMicrotask(() => this.emit(name, payload))
            },
        }
        globalThis.fetch = async (url, options) => {
            requests.push({ url, ...options })
            return options.method === 'POST'
                ? posts.shift() ?? { ok: true }
                : { ok: true, json: async () => snapshots.shift() }
        }
        globalThis.ShopwareComponent = class {
            options = { ...this.constructor.options, cartJsonUrl: '/cart.json', currency: 'EUR', addPath: '/add' }
        }
        const { default: Cart } = await import('../../../src/Resources/views/components/Cart.js')
        cart = new Cart()
        cart.options.changeQuantityPath = '/update/' + cart.options.placeholderId
        cart.options.deletePath = '/remove/' + cart.options.placeholderId
        cart.init()
    })

    afterEach(() => {
        cart.destroy()
        analytics.destroy()
        uninstallDom()
    })

    it('coalesces pending quantities per line and waits for each count before the next mutation', async () => {
        updateConsent({ analytics: false })
        const first = Promise.withResolvers()
        const count = Promise.withResolvers()
        posts.push(first.promise)
        snapshots.push(count.promise, { lineItems: [line('a', 2)] }, { lineItems: [line('a', 5)] })

        window.Shopware.emit('ViewsTheme:Cart:Update', { lineItemId: 'a', quantity: 2 })
        window.Shopware.emit('ViewsTheme:Cart:Update', { lineItemId: 'a', quantity: 3 })
        window.Shopware.emit('ViewsTheme:Cart:Remove', { lineItemId: 'b' })
        window.Shopware.emit('ViewsTheme:Cart:Update', { lineItemId: 'a', quantity: 5 })
        assert.deepEqual(requests.map(r => r.url), ['/update/a'])
        first.resolve({ ok: true })
        await setImmediate()
        assert.deepEqual(requests.map(r => r.url), ['/update/a', '/cart.json'])
        assert.deepEqual(changed, [])

        count.resolve({ lineItems: [line('a', 2), line('b', 1)] })
        await setImmediate()
        assert.deepEqual(requests.map(r => r.url), ['/update/a', '/cart.json', '/remove/b', '/cart.json', '/update/a', '/cart.json'])
        assert.deepEqual(requests.filter(r => r.method === 'POST').map(r => r.body.get('quantity')), ['2', null, '5'])
        assert.deepEqual(changed.map(r => [r.action, r.count]), [['update', 2], ['remove', 1], ['update', 1]])
    })

    it('reports a failed mutation and drains a queued remove before re-adding the same item', async (t) => {
        updateConsent({ analytics: false })
        t.mock.method(console, 'error', () => {})
        const first = Promise.withResolvers()
        posts.push(first.promise)
        snapshots.push({ lineItems: [] }, { lineItems: [line('a', 1)] })
        window.cartCount = 1
        window.Shopware.emit('ViewsTheme:Cart:Update', { lineItemId: 'a', quantity: 2 })
        window.Shopware.emit('ViewsTheme:Cart:Remove', { lineItemId: 'a' })
        window.Shopware.emit('ViewsTheme:Cart:Add', { items: [{ id: 'a', quantity: 1 }] })
        first.resolve({ ok: false, status: 500 })
        await setImmediate()

        assert.deepEqual(requests.map(r => r.url), ['/update/a', '/remove/a', '/cart.json', '/add', '/cart.json'])
        assert.deepEqual(changed.map(r => [r.action, r.ok, r.count]), [
            ['update', false, 1], ['remove', true, 0], ['add', true, 1],
        ])
    })

    it('lets the same form retry a failed quantity without duplicating a pending update', async (t) => {
        t.mock.method(console, 'error', () => {})
        const { default: QuantityInput } = await import('../../../src/Resources/views/components/LineItem/QuantityInput.js')
        const field = { value: '1' }
        const form = new EventTarget()
        form.querySelector = () => field
        const control = new QuantityInput()
        control.el = form
        control.options.lineItemId = 'a'
        control.init()

        const first = Promise.withResolvers()
        posts.push(first.promise)
        field.value = '2'
        form.dispatchEvent(new Event('change'))
        form.dispatchEvent(new Event('submit'))
        first.resolve({ ok: false, status: 500 })
        await setImmediate()
        assert.deepEqual(changed.map(event => event.ok), [false])

        form.dispatchEvent(new Event('submit'))
        await setImmediate()
        assert.deepEqual(changed.map(event => event.ok), [false, true])
        assert.deepEqual(requests.map(r => r.url), ['/update/a', '/update/a', '/cart.json'])
        control.destroy()
    })

    for (const [component, option] of [['Page', 'pageUrl'], ['Drawer/Body', 'drawerUrl']]) {
        it(`runs one queued ${component} refresh even when the previous request fails`, async (t) => {
            const { default: View } = await import(`../../../src/Resources/views/components/Cart/${component}.js`)
            const first = Promise.withResolvers()
            const next = Promise.withResolvers()
            const responses = [first.promise, next.promise]
            const fetch = t.mock.method(globalThis, 'fetch', () => responses.shift())
            const view = new View()
            const attrs = new Map()
            view.el = {
                closest: () => view.el,
                querySelector: () => null,
                setAttribute: (name, value) => attrs.set(name, value),
                removeAttribute: name => attrs.delete(name),
            }
            view.options[option] = '/refresh'
            view.init()
            const snapshot = { items: [], value: 0 }
            const owner = { getAttribute: () => JSON.stringify({ analytics: snapshot }) }
            const root = `[data-component="ViewsTheme:Cart:${component.replace('/', ':')}"]`
            document.createElement = () => ({
                content: { querySelector: selector => selector === root ? owner : null },
            })

            const refresh = window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true })
            await window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true })
            await window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true })
            assert.equal(fetch.mock.callCount(), 1)
            first.resolve(new Response(null, { status: 500 }))
            await setImmediate()
            assert.equal(fetch.mock.callCount(), 2)
            assert.equal(attrs.get('aria-busy'), 'true')

            next.resolve(new Response('latest'))
            await refresh
            assert.deepEqual(view.analytics, snapshot)
            assert.equal(fetch.mock.callCount(), 2)
            assert.equal(attrs.has('aria-busy'), false)
            view.destroy()
        })
    }

    it('reports the confirmed delta at the resulting unit price with list attribution', async () => {
        snapshots.push({ lineItems: [line('a', 1)] }, { lineItems: [line('a', 3, 2)] })
        await cart._onAdd({
            items: [{ id: 'a', quantity: 5 }],
            item: { item_list_name: 'Sale', item_list_id: 'sale', index: 0 },
        })
        assert.deepEqual(requests.map(r => r.url), ['/cart.json', '/add', '/cart.json'])
        assert.equal(changed[0].count, 1)
        assert.deepEqual(analytics.events, [{
            name: 'add_to_cart',
            parameters: {
                currency: 'EUR', value: 4,
                items: [{
                    item_id: 'SKU-a', item_name: 'Tee', item_brand: 'Brand', item_variant: 'M', item_category: 'Tops',
                    quantity: 2, price: 2, item_list_name: 'Sale', item_list_id: 'sale', index: 0,
                }],
            },
        }])
    })

    it('combines multiple submitted variants and ignores unrelated changes, zeroes and promotions', async () => {
        snapshots.push({ lineItems: [] }, {
            lineItems: [line('a', 1), line('b', 2), line('c', 2), line('other', 3), { ...line('promo', 1), good: false }],
        })
        const formData = new FormData()
        for (const [id, quantity] of Object.entries({ a: 1, b: 2, c: 0, promo: 1 })) {
            formData.append(`lineItems[${id}][quantity]`, quantity)
            formData.append(`lineItems[${id}][id]`, id)
        }
        formData.append('redirectTo', 'frontend.detail.page')
        await cart._onAdd({ formData, url: '/variants' })
        assert.equal(requests[1].url, '/variants')
        assert.equal(requests[1].body.has('redirectTo'), false)
        assert.equal(analytics.events.length, 1)
        assert.equal(analytics.events[0].parameters.value, 9)
        assert.deepEqual(analytics.events[0].parameters.items.map(item => item.item_id), ['SKU-a', 'SKU-b'])
    })

    it('removes only the requested line, even when another line has the same product reference', async () => {
        const first = line('a', 2)
        const second = { ...first, id: 'custom', quantity: 3 }
        snapshots.push({ lineItems: [first, second] }, { lineItems: [first] })
        await cart._onRemove({ lineItemId: 'custom' })
        const [{ name, parameters }] = analytics.events
        assert.equal(name, 'remove_from_cart')
        assert.equal(parameters.items[0].quantity, 3)
        assert.equal(parameters.value, 9)
    })

    it('ignores unchanged carts and incomplete snapshots without blocking the mutation', async () => {
        const same = { lineItems: [line('a', 1)] }
        snapshots.push(same, same, {}, same, same, {}, { lineItems: [{ id: 'a' }] }, same)
        for (let i = 0; i < 4; i++) {
            await cart._onAdd({ items: [{ id: 'a', quantity: 1 }] })
        }
        assert.equal(changed.length, 4)
        assert.ok(changed.every(event => event.ok))
        assert.deepEqual(analytics.events, [])
    })

    it('skips the preflight before consent and never reports an interrupted consent period', async () => {
        updateConsent({ analytics: false })
        snapshots.push({ lineItems: [line('a', 1)] }, { lineItems: [line('a', 1)] }, { lineItems: [line('a', 2)] })
        const first = cart._onAdd({ items: [{ id: 'a', quantity: 1 }] })
        updateConsent({ analytics: true })
        await first
        assert.deepEqual(requests.map(r => r.method), ['POST', 'GET'])
        const second = cart._onAdd({ items: [{ id: 'a', quantity: 1 }] })
        updateConsent({ analytics: false })
        updateConsent({ analytics: true })
        await second
        assert.deepEqual(analytics.events, [])
    })

    it('keeps the redirect fields for the by-number POST and only counts a matching SKU increase', async () => {
        const formData = new FormData()
        formData.set('number', 'sku-a')
        formData.set('redirectTo', 'frontend.checkout.cart.page')
        const source = { action: '/by-number' }
        snapshots.push({ lineItems: [] }, { lineItems: [line('other', 2)] }, { lineItems: [] }, { lineItems: [line('a', 1)] })
        const redirects = []
        for (let i = 0; i < 2; i++) {
            await cart.addByNumber(source, formData, () => redirects.push(analytics.events.length))
        }
        assert.equal(requests[1].url, '/by-number')
        assert.equal(requests[1].redirect, 'manual')
        assert.deepEqual(requests[1].headers, {})
        assert.equal(requests[1].body.get('redirectTo'), 'frontend.checkout.cart.page')
        assert.deepEqual(redirects, [0, 1])
        assert.deepEqual(changed, [])
    })
})
