import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

/**
 * Minimal DOM element supporting attributes, tree traversal, `replaceChildren`,
 * `cloneNode`, and `:scope > template` / attribute selectors used by `GuestPage`.
 */
function createElement(tagName, attrs = {}, children = []) {
    const attrMap = new Map(Object.entries(attrs).map(([k, v]) => [k, String(v)]))

    const el = {
        tagName: tagName.toUpperCase(),
        parent: null,
        children: [],
        get childNodes() {
            return this.children
        },
        isConnected: true,
        getAttribute(name) {
            return attrMap.has(name) ? attrMap.get(name) : null
        },
        setAttribute(name, value) {
            attrMap.set(name, String(value))
        },
        removeAttribute(name) {
            attrMap.delete(name)
        },
        appendChild(child) {
            if (child?.isFragment) {
                for (const item of [...child.children]) {
                    this.appendChild(item)
                }
                return child
            }
            child.parent = this
            child.isConnected = this.isConnected
            this.children.push(child)
            return child
        },
        replaceChildren(...nodes) {
            for (const old of this.children) {
                old.parent = null
                old.isConnected = false
            }
            this.children = []
            for (const node of nodes) {
                this.appendChild(node)
            }
        },
        cloneNode(deep = false) {
            const clonedAttrs = Object.fromEntries(attrMap.entries())
            const clonedChildren = deep ? this.children.map((child) => child.cloneNode(true)) : []
            return createElement(this.tagName, clonedAttrs, clonedChildren)
        },
        querySelector(selector) {
            if (selector === ':scope > template') {
                return this.children.find((child) => child.tagName === 'TEMPLATE') ?? null
            }
            return this.querySelectorAll(selector)[0] ?? null
        },
        querySelectorAll(selector) {
            const attrMatch = selector.match(/^\[([a-z0-9-]+)(?:="([^"]*)")?\]$/i)
            const results = []

            const matches = (node) => {
                if (attrMatch) {
                    const val = node.getAttribute(attrMatch[1])
                    if (val === null) {
                        return false
                    }
                    return attrMatch[2] === undefined ? true : val === attrMatch[2]
                }
                return node.tagName === selector.toUpperCase()
            }

            const walk = (nodes) => {
                for (const node of nodes) {
                    if (matches(node)) {
                        results.push(node)
                    }
                    walk(node.children)
                }
            }
            walk(this.children)
            return results
        },
    }

    for (const child of children) {
        el.appendChild(child)
    }

    return el
}

function createFragment(children = []) {
    return {
        isFragment: true,
        children: [...children],
        get childNodes() {
            return this.children
        },
        cloneNode(deep = false) {
            return createFragment(deep ? this.children.map((child) => child.cloneNode(true)) : [])
        },
    }
}

/**
 * Parses simple nested HTML tags with double- or single-quoted attributes into mock elements.
 *
 * @param {string} html
 */
function parseSimpleHtml(html) {
    const rootChildren = []
    const stack = [{ children: rootChildren }]
    const tagRe = /<(\/)?([a-z0-9-]+)([^>]*?)(\/)?>/gi

    let match
    while ((match = tagRe.exec(html)) !== null) {
        const [, isClosing, tagName, rawAttrs, isSelfClosing] = match
        if (isClosing) {
            if (stack.length > 1) {
                stack.pop()
            }
            continue
        }

        const attrs = {}
        const attrRe = /([a-z0-9-]+)(?:=(?:"([^"]*)"|'([^']*)'))?/gi
        let attrMatch
        while ((attrMatch = attrRe.exec(rawAttrs)) !== null) {
            attrs[attrMatch[1]] = attrMatch[2] ?? attrMatch[3] ?? ''
        }

        const node = createElement(tagName, attrs)
        const parent = stack[stack.length - 1]
        if (parent.appendChild) {
            parent.appendChild(node)
        } else {
            parent.children.push(node)
        }

        if (!isSelfClosing) {
            stack.push(node)
        }
    }

    return createElement('fragment', {}, rootChildren)
}

function pagelet(total, content) {
    return `<div data-component="ViewsTheme:Product:Listing:Results" data-wishlist-total="${total}">${content}</div>`
}

function createHost() {
    const alertEl = createElement('div', { role: 'alert', 'aria-live': 'assertive' })
    const templateEl = createElement('template')
    templateEl.content = createFragment([alertEl])
    const spinnerEl = createElement('div', { role: 'status' })
    const loadingEl = createElement('div', {}, [spinnerEl])

    return createElement(
        'div',
        {
            'data-component': 'ViewsTheme:Wishlist:GuestPage',
            'aria-busy': 'true',
        },
        [loadingEl, templateEl],
    )
}

async function flush() {
    await new Promise((resolve) => setTimeout(resolve, 0))
}

describe('Wishlist:GuestPage', () => {
    let WishlistGuestPage
    let busListeners
    let callMethodCalls
    let mountedComponents
    let fetchCalls
    let fetchHandler
    let consoleError

    function emit(eventName, payload) {
        for (const fn of [...(busListeners.get(eventName) ?? [])]) {
            fn(payload)
        }
    }

    beforeEach(async () => {
        busListeners = new Map()
        callMethodCalls = []
        mountedComponents = []
        fetchCalls = []
        fetchHandler = async () => ({ ok: true, status: 200, text: async () => '' })
        consoleError = console.error
        console.error = () => {}

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }

        globalThis.document = {
            createElement(tag) {
                assert.equal(tag, 'template')
                let content = createFragment([])
                return {
                    get content() {
                        return content
                    },
                    set innerHTML(html) {
                        content = parseSimpleHtml(html)
                    },
                }
            },
        }

        const instances = new Map()
        globalThis.window = {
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
                callMethod(name, method, ...args) {
                    callMethodCalls.push({ name, method, args })
                },
                getComponentInstanceByElement(name, el) {
                    return instances.get(el)?.get(name)
                },
                async getComponent(name) {
                    return class {
                        static componentName = name
                    }
                },
                initializeComponentOnElement(name, component, el) {
                    const existing = instances.get(el)?.get(name)
                    if (existing) {
                        return existing
                    }
                    const instance = new component()
                    const byName = instances.get(el) ?? new Map()
                    byName.set(name, instance)
                    instances.set(el, byName)
                    mountedComponents.push({ name, el })
                    return instance
                },
            },
        }

        globalThis.fetch = async (url, init) => {
            fetchCalls.push({ url: String(url), init })
            return fetchHandler(url, init)
        }

        ;({ default: WishlistGuestPage } = await import(
            '../../../src/Resources/views/components/Wishlist/GuestPage.js'
        ))
    })

    afterEach(() => {
        console.error = consoleError
        delete globalThis.ShopwareComponent
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
    })

    it('loads immediately when window.wishlistProducts is already an object, injects HTML and mounts components', async () => {
        window.wishlistProducts = {
            'p-old': '2025-01-01T00:00:00.000Z',
            'p-new': '2026-06-01T12:00:00.000Z',
        }
        fetchHandler = async () => ({
            ok: true,
            status: 200,
            text: async () =>
                pagelet(2, `
                    <div data-product-information='{"id":"p-new"}'>
                        <button data-component="ViewsTheme:Product:Action:Wishlist"></button>
                    </div>
                    <div data-product-information='{"id":"p-old"}'>
                        <button data-component="ViewsTheme:Product:Action:Wishlist"></button>
                    </div>
                `),
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet' })
        component.init()
        await flush()

        assert.equal(busListeners.size, 0)
        assert.equal(fetchCalls.length, 1)
        assert.equal(fetchCalls[0].url, '/wishlist/guest-pagelet')
        assert.equal(fetchCalls[0].init.method, 'POST')
        assert.equal(fetchCalls[0].init.headers['X-Requested-With'], 'XMLHttpRequest')
        assert.equal(fetchCalls[0].init.headers['Content-Type'], 'application/json')
        assert.deepEqual(JSON.parse(fetchCalls[0].init.body), {
            productIds: ['p-new', 'p-old'],
        })

        assert.equal(host.getAttribute('aria-busy'), null)
        assert.equal(host.querySelectorAll('[data-product-information]').length, 2)
        assert.equal(host.querySelectorAll('[role="status"]').length, 0)
        assert.deepEqual(
            mountedComponents.map((entry) => entry.name),
            [
                'ViewsTheme:Wishlist:GuestPage',
                'ViewsTheme:Product:Listing:Results',
                'ViewsTheme:Product:Action:Wishlist',
                'ViewsTheme:Product:Action:Wishlist',
            ],
        )
        assert.equal(callMethodCalls.length, 0)

        component.destroy()
    })

    it('waits for the first Changed event with action load and unsubscribes afterwards', async () => {
        fetchHandler = async () => ({
            ok: true,
            status: 200,
            text: async () => pagelet(1, `<div data-product-information='{"id":"p1"}'></div>`),
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet' })
        component.init()
        await flush()

        assert.equal(fetchCalls.length, 0)
        assert.equal(host.getAttribute('aria-busy'), 'true')

        // Non-load events are ignored while waiting.
        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'add',
            products: { p1: '2026-01-01T00:00:00.000Z' },
        })
        await flush()
        assert.equal(fetchCalls.length, 0)

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'load',
            products: { p1: '2026-01-01T00:00:00.000Z' },
        })
        await flush()

        assert.equal(fetchCalls.length, 1)
        assert.deepEqual(JSON.parse(fetchCalls[0].init.body), { productIds: ['p1'] })
        assert.equal(busListeners.get('ViewsTheme:Wishlist:Changed').length, 0)
        assert.equal(host.getAttribute('aria-busy'), null)

        // Subsequent load events do not re-fetch.
        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'load',
            products: { p2: '2026-02-01T00:00:00.000Z' },
        })
        await flush()
        assert.equal(fetchCalls.length, 1)

        component.destroy()
    })

    it('sorts product ids newest-first with non-dates last and caps at options.limit', async () => {
        window.wishlistProducts = {
            'p-invalid': 'not-a-date',
            'p-old': '2025-01-01T00:00:00.000Z',
            'p-bool': true,
            'p-newest': '2026-09-10T08:00:00.000Z',
            'p-mid': '2026-03-15T10:00:00.000Z',
            'p-null': null,
        }
        fetchHandler = async () => ({
            ok: true,
            status: 200,
            text: async () =>
                pagelet(4, `<div data-product-information='{"id":"p-newest"}'></div>
                 <div data-product-information='{"id":"p-mid"}'></div>
                 <div data-product-information='{"id":"p-old"}'></div>
                 <div data-product-information='{"id":"p-invalid"}'></div>`),
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, {
            pageletUrl: '/wishlist/guest-pagelet',
            limit: 4,
        })
        component.init()
        await flush()

        assert.deepEqual(JSON.parse(fetchCalls[0].init.body), {
            productIds: ['p-newest', 'p-mid', 'p-old', 'p-invalid'],
        })
        assert.equal(callMethodCalls.length, 0)

        component.destroy()
    })

    it('prunes only the sent ids missing from rendered cards', async () => {
        window.wishlistProducts = {
            p1: '2026-05-01T00:00:00.000Z',
            p2: '2026-04-01T00:00:00.000Z',
            p3: '2026-03-01T00:00:00.000Z',
            p4: '2026-02-01T00:00:00.000Z',
        }
        fetchHandler = async () => ({
            ok: true,
            status: 200,
            text: async () =>
                pagelet(1, `<div data-product-information='{"id":"p1","name":"One"}'></div>`),
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, {
            pageletUrl: '/wishlist/guest-pagelet',
            limit: 3,
        })
        component.init()
        await flush()

        assert.deepEqual(JSON.parse(fetchCalls[0].init.body), {
            productIds: ['p1', 'p2', 'p3'],
        })
        assert.deepEqual(callMethodCalls, [
            {
                name: 'ViewsTheme:Wishlist',
                method: 'pruneGuestIds',
                args: [['p2', 'p3']],
            },
        ])

        component.destroy()
    })

    for (const [description, html] of [
        ['empty response', ''],
        ['unrelated listing', '<div data-component="ViewsTheme:Product:Listing:Results"><div role="status"></div></div>'],
        ['missing empty state', pagelet(0, '')],
        ['incomplete listing', pagelet(2, `<div data-product-information='{"id":"p1"}'></div>`)],
        ['malformed product', pagelet(1, '<div data-product-information="invalid"></div>')],
        ['unrequested product', pagelet(1, `<div data-product-information='{"id":"other"}'></div>`)],
    ]) {
        it(`preserves the guest wishlist on HTTP 200 (${description})`, async () => {
            window.wishlistProducts = { p1: true, p2: true }
            fetchHandler = async () => ({ ok: true, status: 200, text: async () => html })

            const host = createHost()
            const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet' })
            component.init()
            await flush()

            assert.deepEqual(callMethodCalls, [])
            assert.equal(host.getAttribute('aria-busy'), null)
            assert.ok(host.querySelector('[role="alert"]'))
            component.destroy()
        })
    }

    it('prunes all requested IDs when the pagelet explicitly reports an empty wishlist', async () => {
        window.wishlistProducts = { p1: true, p2: true, p3: true }
        fetchHandler = async () => ({
            ok: true,
            status: 200,
            text: async () => pagelet(0, '<div role="status"></div>'),
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet', limit: 2 })
        component.init()
        await flush()

        assert.deepEqual(callMethodCalls, [
            { name: 'ViewsTheme:Wishlist', method: 'pruneGuestIds', args: [['p1', 'p2']] },
        ])
        assert.ok(host.querySelector('[role="status"]'))
        assert.equal(host.getAttribute('aria-busy'), null)
        component.destroy()
    })

    it('removes aria-busy, shows the error alert, and does not prune on fetch failure', async () => {
        window.wishlistProducts = {
            p1: '2026-05-01T00:00:00.000Z',
        }
        fetchHandler = async () => ({
            ok: false,
            status: 500,
            text: async () => 'Server Error',
        })

        const host = createHost()
        const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet' })
        component.init()
        await flush()

        assert.equal(host.getAttribute('aria-busy'), null)
        assert.equal(host.querySelectorAll('[role="status"]').length, 0)
        assert.equal(host.querySelectorAll('[role="alert"]').length, 1)
        assert.equal(callMethodCalls.length, 0)

        component.destroy()
    })

    it('unsubscribes when destroyed while waiting for load', async () => {
        const host = createHost()
        const component = new WishlistGuestPage(host, { pageletUrl: '/wishlist/guest-pagelet' })
        component.init()

        assert.equal(busListeners.get('ViewsTheme:Wishlist:Changed').length, 1)

        component.destroy()
        assert.equal(busListeners.get('ViewsTheme:Wishlist:Changed').length, 0)

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'load',
            products: { p1: '2026-01-01T00:00:00.000Z' },
        })
        await flush()

        assert.equal(fetchCalls.length, 0)
    })
})
