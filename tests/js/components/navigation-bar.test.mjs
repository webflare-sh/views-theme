import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class ShopwareComponent {
    constructor(el, options = {}) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}

const { default: NavigationBar } = await import(
    '../../../src/Resources/views/components/Navigation/Bar.js'
)

function el(tag, attrs = {}, children = []) {
    const attrMap = new Map(Object.entries(attrs).map(([name, value]) => [name, String(value)]))
    const node = {
        tag,
        children,
        classList: {
            classes: new Set(),
            add(name) {
                this.classes.add(name)
            },
        },
        setAttribute(name, value) {
            attrMap.set(name, String(value))
        },
        getAttribute(name) {
            return attrMap.has(name) ? attrMap.get(name) : null
        },
        querySelector(selector) {
            return node.querySelectorAll(selector)[0] ?? null
        },
        querySelectorAll(selector) {
            const name = selector.match(/^\[([^\]]+)\]$/)?.[1]
            const found = []
            const walk = (current) => {
                for (const child of current.children) {
                    if (name && child.getAttribute(name) != null) {
                        found.push(child)
                    }
                    walk(child)
                }
            }
            walk(node)
            return found
        },
        addEventListener() {},
        removeEventListener() {},
    }

    for (const child of children) {
        child.parent = node
    }

    return node
}

describe('Navigation:Bar active path', () => {
    beforeEach(() => {
        globalThis.document = {
            addEventListener() {},
            removeEventListener() {},
        }
        globalThis.window = {}
    })

    it('marks the active category and its ancestors, and aria-current only on the active category', () => {
        const home = el('a', { 'data-navigation-id': 'root' })
        const parentLink = el('a', { 'data-navigation-id': 'parent' })
        const parent = el('div', { 'data-navigation-id': 'parent' }, [parentLink])
        const leafLink = el('a', { 'data-navigation-id': 'leaf' })
        const leaf = el('div', { 'data-navigation-id': 'leaf' }, [leafLink])
        const nav = el('nav', {}, [home, parent, leaf])

        window.activeRoute = 'frontend.navigation.page'
        window.activeNavigationId = 'leaf'
        window.activeNavigationPathIdList = ['root', 'parent']

        const bar = new NavigationBar(nav, { homeId: 'root' })
        bar.init()

        assert.equal(leafLink.getAttribute('data-active'), 'true')
        assert.equal(leafLink.getAttribute('aria-current'), 'page')
        assert.equal(leafLink.classList.classes.has('fw-semibold'), true)

        assert.equal(parentLink.getAttribute('data-active'), 'true')
        assert.equal(parentLink.getAttribute('aria-current'), null)
        assert.equal(parent.getAttribute('data-active'), null)
        assert.equal(leaf.getAttribute('data-active'), null)

        assert.equal(home.getAttribute('data-active'), null)
        assert.equal(home.getAttribute('aria-current'), null)
    })

    it('marks the home link on the homepage', () => {
        const home = el('a', { 'data-navigation-id': 'root' })
        const nav = el('nav', {}, [home])

        window.activeRoute = 'frontend.home.page'
        window.activeNavigationId = 'root'
        window.activeNavigationPathIdList = []

        const bar = new NavigationBar(nav, { homeId: 'root' })
        bar.init()

        assert.equal(home.getAttribute('aria-current'), 'page')
        assert.equal(home.getAttribute('data-active'), 'true')
    })

    for (const route of [
        'frontend.checkout.cart.page',
        'frontend.account.login.page',
        'frontend.search.page',
        'frontend.cms.page',
        'frontend.error.page',
        undefined,
    ]) {
        it(`ignores the navigation root fallback on ${route}`, () => {
            const home = el('a', { 'data-navigation-id': 'root' })
            const nav = el('nav', {}, [home])
            window.activeRoute = route
            window.activeNavigationId = 'root'
            window.activeNavigationPathIdList = ['root']

            new NavigationBar(nav, { homeId: 'root' }).init()

            assert.equal(home.getAttribute('data-active'), null)
            assert.equal(home.getAttribute('aria-current'), null)
        })
    }

    it('marks flyout controls, including folder text, after the flyout is inserted', () => {
        const nav = el('nav')
        window.activeNavigationId = 'child'
        window.activeNavigationPathIdList = ['folder']

        const bar = new NavigationBar(nav)
        bar.init()

        const folder = el('span', { 'data-navigation-id': 'folder' })
        const child = el('a', { 'data-navigation-id': 'child' })
        const flyout = el('div', {}, [folder, child])

        bar._setActiveItems(flyout)

        assert.equal(folder.getAttribute('data-active'), 'true')
        assert.equal(folder.getAttribute('aria-current'), null)
        assert.equal(child.getAttribute('data-active'), 'true')
        assert.equal(child.getAttribute('aria-current'), 'page')
    })
})
