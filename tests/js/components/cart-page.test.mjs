import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

describe('Cart:Page', () => {
    let CartPage
    let listeners

    beforeEach(async () => {
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        installFragmentDom()
        listeners = new Map()
        globalThis.window = {
            Shopware: {
                on: (name, handler) => listeners.set(name, handler),
                off: (name) => listeners.delete(name),
            },
        }
        ;({ default: CartPage } = await import('../../../src/Resources/views/components/Cart/Page.js'))
    })

    async function refresh(t, html) {
        t.mock.method(globalThis, 'fetch', async () => new Response(html))
        await listeners.get('ViewsTheme:Cart:Changed')({ ok: true })
    }

    it('expands the main column and removes checkout when the cart becomes empty', async (t) => {
        const items = el('div', { 'data-component': 'ViewsTheme:LineItems:Table' }, ['Product'])
        const main = el('div', { 'data-cart-page-main': '', class: 'vi-cart-page__main g-col-xl-5' }, [items])
        const aside = el('div', { 'data-component': 'ViewsTheme:Cart:Page:Aside' })
        const root = el('div', { 'data-component': 'ViewsTheme:Cart:Page' }, [main, aside])
        const page = new CartPage(root, { pageUrl: '/cart' })
        page.init()
        t.after(() => page.destroy())

        await refresh(t, `
            <div data-component="ViewsTheme:Cart:Page">
                <div data-cart-page-main class="vi-cart-page__main g-col-xl-8">
                    <div data-component="ViewsTheme:LineItems:Table">Empty cart</div>
                </div>
            </div>
        `)

        assert.equal(root.querySelector('[data-cart-page-main]'), main)
        assert.equal(main.className, 'vi-cart-page__main g-col-xl-8')
        assert.equal(main.querySelector('[data-component="ViewsTheme:LineItems:Table"]').text, 'Empty cart')
        assert.equal(root.querySelector('[data-component="ViewsTheme:Cart:Page:Aside"]'), null)
    })

    it('uses the latest cart for a delayed view, replacing the whole checkout aside', async (t) => {
        const analytics = setupAnalytics()
        updateConsent({ analytics: false })
        const checkout = el('a', { 'data-component': 'ViewsTheme:Cart:Action:Checkout' })
        const aside = el('div', { 'data-component': 'ViewsTheme:Cart:Page:Aside' }, [checkout])
        const root = el('div', { 'data-component': 'ViewsTheme:Cart:Page' }, [aside])
        const page = new CartPage(root, { pageUrl: '/cart', analytics: { value: 10, items: [{ item_id: 'SKU' }] } })
        page.init()
        t.after(() => {
            page.destroy()
            analytics.destroy()
        })

        const fresh = { value: 4, items: [{ item_id: 'SKU' }] }
        await refresh(t, `
            <div data-component="ViewsTheme:Cart:Page" data-component-options='${JSON.stringify({ analytics: fresh })}'>
                <div data-component="ViewsTheme:Cart:Page:Aside">
                    <a data-component="ViewsTheme:Cart:Action:Checkout" href="/checkout/confirm">Checkout</a>
                </div>
            </div>
        `)
        const nextCheckout = root.querySelector('[data-component="ViewsTheme:Cart:Action:Checkout"]')
        assert.ok(nextCheckout)
        assert.notEqual(nextCheckout, checkout)
        assert.deepEqual(page.analytics, fresh)
        updateConsent({ analytics: true })
        assert.deepEqual(analytics.events, [{ name: 'view_cart', parameters: fresh }])
    })
})

function installFragmentDom() {
    globalThis.document = {
        createElement(tag) {
            return el(tag)
        },
    }
}

function el(tag, attrs = {}, children = []) {
    const attributes = new Map(Object.entries(attrs).map(([name, value]) => [name, String(value)]))
    const node = {
        tag,
        parent: null,
        children: [],
        text: '',
        content: null,
        getAttribute(name) {
            return attributes.has(name) ? attributes.get(name) : null
        },
        get className() {
            return attributes.get('class') ?? ''
        },
        set className(value) {
            attributes.set('class', value)
        },
        removeAttribute(name) {
            attributes.delete(name)
        },
        setAttribute(name, value) {
            attributes.set(name, String(value))
        },
        appendChild(child) {
            if (child.content && child.tag === 'template') {
                return this.appendChild(child.content)
            }
            if (child.fragment) {
                for (const item of [...child.children]) {
                    this.appendChild(item)
                }
                return child
            }
            if (child.parent) {
                child.parent.children = child.parent.children.filter((item) => item !== child)
            }
            child.parent = this
            this.children.push(child)
            return child
        },
        replaceWith(next) {
            const parent = this.parent
            const index = parent.children.indexOf(this)
            if (next.parent) {
                next.parent.children = next.parent.children.filter((item) => item !== next)
            }
            next.parent = parent
            parent.children.splice(index, 1, next)
            this.parent = null
        },
        remove() {
            if (!this.parent) {
                return
            }
            this.parent.children = this.parent.children.filter((item) => item !== this)
            this.parent = null
        },
        querySelector(selector) {
            return query(this, selector)[0] ?? null
        },
        set innerHTML(html) {
            this.content = fragment(html)
        },
    }

    for (const child of children) {
        if (typeof child === 'string') {
            node.text += child
            continue
        }
        node.appendChild(child)
    }

    return node
}

function fragment(html) {
    const root = el('#fragment')
    root.fragment = true
    const stack = [root]
    const re = /<(\/?)([a-zA-Z][\w:-]*)([^>]*)>|([^<]+)/g
    let match = re.exec(html)
    while (match) {
        const closing = match[1] === '/'
        const tag = match[2]?.toLowerCase()
        if (tag && closing) {
            if (stack.length > 1) {
                stack.pop()
            }
        } else if (tag) {
            const child = el(tag, parseAttrs(match[3].replace(/\/\s*$/, '')))
            stack[stack.length - 1].appendChild(child)
            const selfClosing = /\/\s*$/.test(match[3]) || tag === 'input'
            if (!selfClosing) {
                stack.push(child)
            }
        } else if (match[4] && match[4].trim()) {
            stack[stack.length - 1].text += match[4].trim()
        }
        match = re.exec(html)
    }
    return root
}

function parseAttrs(text) {
    const attrs = {}
    const re = /([^\s=]+)(?:=(?:"([^"]*)"|'([^']*)'))?/g
    let match = re.exec(text)
    while (match) {
        attrs[match[1]] = match[2] ?? match[3] ?? ''
        match = re.exec(text)
    }
    return attrs
}

function query(root, selector) {
    const match = selector.match(/^\[([^=\]]+)(?:="([^"]+)")?\]$/)
    if (!match) {
        return []
    }
    const results = []
    const walk = (node) => {
        for (const child of node.children) {
            const value = child.getAttribute(match[1])
            if (value !== null && (match[2] === undefined || value === match[2])) {
                results.push(child)
            }
            walk(child)
        }
    }
    walk(root)
    return results
}
