import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

function createStorage() {
    const map = new Map()
    const writes = []
    const removals = []

    return {
        getItem(key) {
            return map.has(key) ? map.get(key) : null
        },
        setItem(key, value) {
            const raw = String(value)
            map.set(key, raw)
            writes.push({ key, value: raw })
        },
        removeItem(key) {
            map.delete(key)
            removals.push(key)
        },
        _map: map,
        _writes: writes,
        _removals: removals,
    }
}

async function flush() {
    await new Promise((resolve) => setTimeout(resolve, 0))
}

describe('Wishlist.pruneGuestIds', () => {
    let Wishlist
    let localStorage
    let emittedQueued
    let busListeners

    beforeEach(async () => {
        localStorage = createStorage()
        emittedQueued = []
        busListeners = new Map()

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.document = { cookie: '' }
        globalThis.window = {
            salesChannelId: 'sc-1',
            useDefaultCookieConsent: false,
            localStorage,
            Shopware: {
                on(eventName, fn) {
                    const list = busListeners.get(eventName) ?? []
                    list.push(fn)
                    busListeners.set(eventName, list)
                },
                off(eventName, fn) {
                    const list = busListeners.get(eventName)
                    if (list) {
                        busListeners.set(eventName, list.filter((item) => item !== fn))
                    }
                },
                emit() {},
                emitQueued(eventName, payload) {
                    emittedQueued.push({ eventName, payload })
                },
            },
        }
        globalThis.fetch = async () => ({
            ok: true,
            status: 200,
            json: async () => ['p1', 'p2'],
        })

        ;({ default: Wishlist } = await import('../../../src/Resources/views/components/Wishlist.js'))
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
    })

    it('reports only completed consented wishlist mutations with product details', async () => {
        const { events, destroy } = setupAnalytics()
        const wishlist = new Wishlist({})
        wishlist.init()
        const item = { item_id: 'SKU', price: 10 }
        const payload = { productId: 'internal', item, currency: 'EUR' }
        wishlist._onToggle(payload)
        await flush()
        wishlist._onToggle(payload)
        await flush()
        assert.deepEqual(events.map(({ name }) => name), ['add_to_wishlist', 'remove_from_wishlist'])
        assert.deepEqual(events[0].parameters, { currency: 'EUR', value: 10, items: [item] })

        wishlist._onToggle(payload)
        updateConsent({ analytics: false })
        updateConsent({ analytics: true })
        await flush()
        assert.equal(events.length, 2)
        wishlist.destroy()
        destroy()
    })

    it('removes matching guest ids with one storage write and one prune Changed event', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({
                p1: '2026-01-01T00:00:00.000Z',
                p2: '2026-02-01T00:00:00.000Z',
                p3: '2026-03-01T00:00:00.000Z',
            }),
        )

        const wishlist = new Wishlist({}, { loggedIn: false })
        wishlist.init()
        await flush()

        emittedQueued.length = 0
        localStorage._writes.length = 0
        localStorage._removals.length = 0

        wishlist.pruneGuestIds(['p1', 'p3', 'not-present', 'p1'])

        assert.equal(localStorage._writes.length, 1)
        assert.equal(localStorage._removals.length, 0)
        assert.equal(localStorage._writes[0].key, 'wishlist-sc-1')
        assert.deepEqual(JSON.parse(localStorage._writes[0].value), {
            p2: '2026-02-01T00:00:00.000Z',
        })
        assert.equal(window.wishlistCount, 1)
        assert.deepEqual(window.wishlistProducts, {
            p2: '2026-02-01T00:00:00.000Z',
        })
        assert.deepEqual(emittedQueued, [
            {
                eventName: 'ViewsTheme:Wishlist:Changed',
                payload: {
                    ok: true,
                    count: 1,
                    action: 'prune',
                    productId: null,
                    products: { p2: '2026-02-01T00:00:00.000Z' },
                    error: null,
                    source: null,
                },
            },
        ])

        wishlist.destroy()
    })

    it('removes the storage key when the last guest id is pruned', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({ p1: '2026-01-01T00:00:00.000Z' }),
        )

        const wishlist = new Wishlist({}, { loggedIn: false })
        wishlist.init()
        await flush()

        emittedQueued.length = 0
        localStorage._writes.length = 0
        localStorage._removals.length = 0

        wishlist.pruneGuestIds(['p1'])

        assert.equal(localStorage._writes.length, 0)
        assert.deepEqual(localStorage._removals, ['wishlist-sc-1'])
        assert.equal(window.wishlistCount, 0)
        assert.deepEqual(window.wishlistProducts, {})
        assert.equal(emittedQueued.length, 1)
        assert.equal(emittedQueued[0].payload.ok, true)
        assert.equal(emittedQueued[0].payload.action, 'prune')
        assert.equal(emittedQueued[0].payload.count, 0)

        wishlist.destroy()
    })

    it('is a no-op when logged in', async () => {
        const wishlist = new Wishlist({}, {
            loggedIn: true,
            listPath: '/wishlist/list',
        })
        wishlist.init()
        await flush()

        emittedQueued.length = 0
        localStorage._writes.length = 0
        localStorage._removals.length = 0

        wishlist.pruneGuestIds(['p1'])

        assert.equal(localStorage._writes.length, 0)
        assert.equal(localStorage._removals.length, 0)
        assert.equal(emittedQueued.length, 0)
        assert.equal(window.wishlistCount, 2)
        assert.deepEqual(window.wishlistProducts, { p1: true, p2: true })

        wishlist.destroy()
    })

    it('is a no-op when nothing matches or input is empty', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({ p1: '2026-01-01T00:00:00.000Z' }),
        )

        const wishlist = new Wishlist({}, { loggedIn: false })
        wishlist.init()
        await flush()

        emittedQueued.length = 0
        localStorage._writes.length = 0
        localStorage._removals.length = 0

        wishlist.pruneGuestIds(['unknown', 'toString'])
        wishlist.pruneGuestIds([])
        wishlist.pruneGuestIds(null)

        assert.equal(localStorage._writes.length, 0)
        assert.equal(localStorage._removals.length, 0)
        assert.equal(emittedQueued.length, 0)
        assert.equal(window.wishlistCount, 1)

        wishlist.destroy()
    })
})

describe('Wishlist merge event', () => {
    let Wishlist
    let localStorage
    let emittedQueued
    let busListeners
    let requests

    beforeEach(async () => {
        localStorage = createStorage()
        emittedQueued = []
        busListeners = new Map()
        requests = []

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.document = { cookie: '' }
        globalThis.window = {
            salesChannelId: 'sc-1',
            useDefaultCookieConsent: false,
            localStorage,
            Shopware: {
                on(eventName, fn) {
                    const list = busListeners.get(eventName) ?? []
                    list.push(fn)
                    busListeners.set(eventName, list)
                },
                off(eventName, fn) {
                    const list = busListeners.get(eventName)
                    if (list) {
                        busListeners.set(eventName, list.filter((item) => item !== fn))
                    }
                },
                emit() {},
                emitQueued(eventName, payload) {
                    emittedQueued.push({ eventName, payload })
                },
            },
        }
        globalThis.fetch = async (url, init = {}) => {
            requests.push({ url: String(url), init })
            if (String(url) === '/wishlist/merge') {
                return { ok: true, status: 200, json: async () => ({}) }
            }
            return {
                ok: true,
                status: 200,
                json: async () => ['p1', 'p2'],
            }
        }

        ;({ default: Wishlist } = await import('../../../src/Resources/views/components/Wishlist.js'))
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
    })

    it('emits ViewsTheme:Wishlist:Merged via emitQueued after a successful guest merge and clears local storage', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({
                p1: '2026-01-01T00:00:00.000Z',
                p2: '2026-01-02T00:00:00.000Z',
            }),
        )

        const wishlist = new Wishlist({}, {
            loggedIn: true,
            mergePath: '/wishlist/merge',
            listPath: '/wishlist/list',
        })
        wishlist.init()
        await flush()

        const mergedEvents = emittedQueued.filter(
            (entry) => entry.eventName === 'ViewsTheme:Wishlist:Merged',
        )
        assert.deepEqual(mergedEvents, [
            {
                eventName: 'ViewsTheme:Wishlist:Merged',
                payload: { count: 2 },
            },
        ])
        assert.deepEqual(localStorage._removals, ['wishlist-sc-1'])
        assert.equal(requests[0].url, '/wishlist/merge')
        assert.equal(requests[0].init.method, 'POST')
        assert.deepEqual(JSON.parse(requests[0].init.body), { productIds: ['p1', 'p2'] })

        wishlist.destroy()
    })

    it('does not emit ViewsTheme:Wishlist:Merged when logged in with no guest ids', async () => {
        const wishlist = new Wishlist({}, {
            loggedIn: true,
            mergePath: '/wishlist/merge',
            listPath: '/wishlist/list',
        })
        wishlist.init()
        await flush()

        assert.equal(
            emittedQueued.some((entry) => entry.eventName === 'ViewsTheme:Wishlist:Merged'),
            false,
        )
        assert.equal(
            requests.some((request) => request.url === '/wishlist/merge'),
            false,
        )

        wishlist.destroy()
    })

    it('does not emit ViewsTheme:Wishlist:Merged when the merge request fails', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({ p1: '2026-01-01T00:00:00.000Z' }),
        )
        globalThis.fetch = async (url, init = {}) => {
            requests.push({ url: String(url), init })
            if (String(url) === '/wishlist/merge') {
                return { ok: false, status: 500, json: async () => ({}) }
            }
            return {
                ok: true,
                status: 200,
                json: async () => [],
            }
        }

        const wishlist = new Wishlist({}, {
            loggedIn: true,
            mergePath: '/wishlist/merge',
            listPath: '/wishlist/list',
        })
        wishlist.init()
        await flush()

        assert.equal(
            emittedQueued.some((entry) => entry.eventName === 'ViewsTheme:Wishlist:Merged'),
            false,
        )
        assert.deepEqual(localStorage._removals, [])

        wishlist.destroy()
    })

    it('does not merge or emit ViewsTheme:Wishlist:Merged when guest', async () => {
        localStorage._map.set(
            'wishlist-sc-1',
            JSON.stringify({ p1: '2026-01-01T00:00:00.000Z' }),
        )

        const wishlist = new Wishlist({}, {
            loggedIn: false,
            mergePath: '/wishlist/merge',
            listPath: '/wishlist/list',
        })
        wishlist.init()
        await flush()

        assert.equal(requests.length, 0)
        assert.equal(
            emittedQueued.some((entry) => entry.eventName === 'ViewsTheme:Wishlist:Merged'),
            false,
        )

        wishlist.destroy()
    })
})
