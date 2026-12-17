import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createElement(tagName, attrs = {}, children = []) {
    const attrMap = new Map(Object.entries(attrs).map(([k, v]) => [k, String(v)]))
    const classes = new Set((attrs.class ?? '').split(/\s+/).filter(Boolean))
    const listeners = new Map()

    const matches = (node, selector) => {
        const attrMatch = selector.match(/^\[([a-z0-9-]+)(?:="([^"]*)")?\]$/i)
        if (attrMatch) {
            const val = node.getAttribute(attrMatch[1])
            if (val === null) {
                return false
            }
            return attrMatch[2] === undefined ? true : val === attrMatch[2]
        }

        return node.tagName === selector.toUpperCase()
    }

    const el = {
        tagName: tagName.toUpperCase(),
        parentElement: null,
        children: [],
        textContent: '',
        classList: {
            add(name) {
                classes.add(name)
            },
            remove(name) {
                classes.delete(name)
            },
            contains(name) {
                return classes.has(name)
            },
        },
        getAttribute(name) {
            return attrMap.has(name) ? attrMap.get(name) : null
        },
        setAttribute(name, value) {
            attrMap.set(name, String(value))
        },
        removeAttribute(name) {
            attrMap.delete(name)
        },
        addEventListener(type, fn) {
            const list = listeners.get(type) ?? []
            list.push(fn)
            listeners.set(type, list)
        },
        removeEventListener(type, fn) {
            const list = listeners.get(type)
            if (list) {
                listeners.set(type, list.filter((item) => item !== fn))
            }
        },
        appendChild(child) {
            child.parentElement = this
            this.children.push(child)
            return child
        },
        remove() {
            if (!this.parentElement) {
                return
            }
            this.parentElement.children = this.parentElement.children.filter((child) => child !== this)
            this.parentElement = null
        },
        closest(selector) {
            let current = this
            while (current) {
                if (matches(current, selector)) {
                    return current
                }
                current = current.parentElement
            }
            return null
        },
        querySelector(selector) {
            return this.querySelectorAll(selector)[0] ?? null
        },
        querySelectorAll(selector) {
            const found = []
            const walk = (nodes) => {
                for (const node of nodes) {
                    if (matches(node, selector)) {
                        found.push(node)
                    }
                    walk(node.children)
                }
            }
            walk(this.children)
            return found
        },
    }

    for (const child of children) {
        el.appendChild(child)
    }

    return el
}

function buildListing(productIds) {
    const cards = new Map()
    const buttons = new Map()

    const listEl = createElement(
        'div',
        { role: 'list' },
        productIds.map((id) => {
            const icon = createElement('span', { class: 'icon icon-heart-bold', 'aria-hidden': 'true' })
            const button = createElement(
                'button',
                { 'data-component': 'ViewsTheme:Product:Action:Wishlist' },
                [icon],
            )
            const cover = createElement('a', {}, [button])
            const card = createElement(
                'div',
                {
                    role: 'listitem',
                    'data-product-information': JSON.stringify({ id }),
                },
                [cover],
            )

            cards.set(id, card)
            buttons.set(id, button)

            return card
        }),
    )

    const results = createElement(
        'div',
        { 'data-component': 'ViewsTheme:Product:Listing:Results' },
        [listEl],
    )

    return { results, listEl, cards, buttons }
}

describe('Product:Action:Wishlist removeCard', () => {
    let ProductActionWishlist
    let busListeners
    let reloadCount

    function emit(eventName, payload) {
        for (const fn of [...(busListeners.get(eventName) ?? [])]) {
            fn(payload)
        }
    }

    beforeEach(async () => {
        busListeners = new Map()
        reloadCount = 0

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }

        globalThis.window = {
            wishlistProducts: { p1: true, p2: true },
            location: {
                href: 'https://shop.test/wishlist',
                reload() {
                    reloadCount += 1
                },
            },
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
            },
        }

        ;({ default: ProductActionWishlist } = await import(
            '../../../src/Resources/views/components/Product/Action/Wishlist.js'
        ))
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.window
    })

    it('updates the visible label without overwriting the decorative icon', () => {
        const { buttons } = buildListing(['p1'])
        const button = buttons.get('p1')
        const icon = button.children[0]
        const label = createElement('span')
        button.appendChild(label)
        const action = new ProductActionWishlist(button, {
            productId: 'p1',
            showText: true,
            icons: { add: 'heart-bold', remove: 'heart-fill' },
        })
        action.init()
        assert.equal(icon.classList.contains('icon-heart-fill'), true)
        assert.equal(icon.textContent, '')
        assert.equal(label.textContent, action.options.texts.remove)
        action.destroy()
    })

    it('removes the card on successful remove when removeCard is true without reloading while cards remain', () => {
        const { results, listEl, cards, buttons } = buildListing(['p1', 'p2'])
        const first = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        const second = new ProductActionWishlist(buttons.get('p2'), {
            productId: 'p2',
            removeCard: true,
        })
        first.init()
        second.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p1',
            products: { p2: true },
            count: 1,
            source: buttons.get('p1'),
        })

        assert.equal(cards.get('p1').parentElement, null)
        assert.equal(cards.get('p2').parentElement, listEl)
        assert.equal(results.querySelectorAll('[role="listitem"]').length, 1)
        assert.equal(reloadCount, 0)
        assert.equal(window.location.href, 'https://shop.test/wishlist')

        first.destroy()
        second.destroy()
    })

    it('reloads the page when removing the last card and URL has no p parameter', () => {
        const { results, cards, buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p1',
            products: {},
            count: 0,
            source: buttons.get('p1'),
        })

        assert.equal(cards.get('p1').parentElement, null)
        assert.equal(results.querySelectorAll('[role="listitem"]').length, 0)
        assert.equal(reloadCount, 1)
        assert.equal(window.location.href, 'https://shop.test/wishlist')

        heart.destroy()
    })

    it('navigates to URL without p instead of reloading when removing the last card on a paginated URL', () => {
        window.location.href = 'https://shop.test/wishlist?p=2&order=name-asc'

        const { cards, buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p1',
            products: {},
            count: 0,
            source: buttons.get('p1'),
        })

        assert.equal(cards.get('p1').parentElement, null)
        assert.equal(reloadCount, 0)
        assert.equal(window.location.href, 'https://shop.test/wishlist?order=name-asc')

        heart.destroy()
    })

    it('drops the query string cleanly when p is the only query parameter', () => {
        window.location.href = 'https://shop.test/wishlist?p=3'

        const { buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p1',
            products: {},
            count: 0,
            source: buttons.get('p1'),
        })

        assert.equal(reloadCount, 0)
        assert.equal(window.location.href, 'https://shop.test/wishlist')

        heart.destroy()
    })

    it('does not remove the card when removeCard is false', () => {
        const { listEl, cards, buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: false,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p1',
            products: {},
            count: 0,
            source: buttons.get('p1'),
        })

        assert.equal(cards.get('p1').parentElement, listEl)
        assert.equal(buttons.get('p1').getAttribute('aria-pressed'), 'false')
        assert.equal(reloadCount, 0)

        heart.destroy()
    })

    it('does not remove the card when Changed reports ok false', () => {
        const { listEl, cards, buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: false,
            action: 'remove',
            productId: 'p1',
            products: { p1: true },
            count: 1,
            source: buttons.get('p1'),
        })

        emit('ViewsTheme:Wishlist:Changed', {
            ok: false,
            action: 'remove',
            productId: 'p1',
            products: { p1: true },
            count: 1,
            source: null,
        })

        assert.equal(cards.get('p1').parentElement, listEl)
        assert.equal(reloadCount, 0)

        heart.destroy()
    })

    it('ignores non-remove actions and removals for other products', () => {
        const { listEl, cards, buttons } = buildListing(['p1'])
        const heart = new ProductActionWishlist(buttons.get('p1'), {
            productId: 'p1',
            removeCard: true,
        })
        heart.init()

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'load',
            products: {},
            count: 0,
        })

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'add',
            productId: 'p1',
            products: { p1: true },
            count: 1,
        })

        emit('ViewsTheme:Wishlist:Changed', {
            ok: true,
            action: 'remove',
            productId: 'p2',
            products: { p1: true },
            count: 1,
        })

        assert.equal(cards.get('p1').parentElement, listEl)
        assert.equal(reloadCount, 0)

        heart.destroy()
    })
})
