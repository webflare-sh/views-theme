import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createMain(className) {
    return { className }
}

function createRoot(main) {
    return {
        querySelector(selector) {
            return selector === '[data-cart-page-main]' ? main : null
        },
    }
}

describe('Cart:Page', () => {
    let CartPage

    beforeEach(async () => {
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.window = { Shopware: { on() {}, off() {} } }
        ;({ default: CartPage } = await import('../../../src/Resources/views/components/Cart/Page.js'))
    })

    it('syncs the main wrapper classes from the refreshed markup', () => {
        const main = createMain('vi-cart-page__main g-col-xl-5')
        const page = new CartPage(createRoot(main))

        page._syncClass(createRoot(createMain('vi-cart-page__main g-col-xl-8')), '[data-cart-page-main]')

        assert.equal(main.className, 'vi-cart-page__main g-col-xl-8')
    })

    it('leaves the wrapper alone when the refreshed markup has none', () => {
        const main = createMain('vi-cart-page__main g-col-xl-5')
        const page = new CartPage(createRoot(main))

        page._syncClass(createRoot(null), '[data-cart-page-main]')

        assert.equal(main.className, 'vi-cart-page__main g-col-xl-5')
    })

    it('swaps the hidden line items and keeps the checkout click listener', () => {
        installFragmentDom()
        const checkout = el('a', {
            'data-component': 'ViewsTheme:Cart:Action:Checkout',
            class: 'begin-checkout-btn',
            href: '/checkout/confirm',
        })
        let began = 0
        checkout.addEventListener('click', () => {
            began += 1
        })
        const aside = el('div', { 'data-component': 'ViewsTheme:Cart:Page:Aside' }, [
            el('div', { 'data-component': 'ViewsTheme:Cart:Summary' }, ['old total']),
            checkout,
        ])
        const lineItems = el('div', {
            'data-component': 'ViewsTheme:Analytics:LineItems',
            'data-value': '10',
        })
        const root = el('div', { 'data-component': 'ViewsTheme:Cart:Page' }, [lineItems, aside])
        const page = new CartPage(root)

        page._apply(`
            <div data-component="ViewsTheme:Cart:Page">
                <div data-component="ViewsTheme:Analytics:LineItems" data-value="4"></div>
                <div data-component="ViewsTheme:Cart:Page:Aside">
                    <div data-component="ViewsTheme:Cart:Summary">new total</div>
                    <a data-component="ViewsTheme:Cart:Action:Checkout" class="begin-checkout-btn" href="/checkout/confirm">Checkout</a>
                </div>
            </div>
        `)

        const nextItems = root.querySelector('[data-component="ViewsTheme:Analytics:LineItems"]')
        const nextCheckout = root.querySelector('[data-component="ViewsTheme:Cart:Action:Checkout"]')
        assert.equal(nextItems.getAttribute('data-value'), '4')
        assert.notEqual(nextItems, lineItems)
        assert.equal(nextCheckout, checkout)
        assert.equal(root.querySelector('[data-component="ViewsTheme:Cart:Summary"]').text, 'new total')
        nextCheckout.dispatchEvent('click')
        assert.equal(began, 1)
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
        listeners: {},
        content: null,
        getAttribute(name) {
            return attributes.has(name) ? attributes.get(name) : null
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
        addEventListener(type, fn) {
            this.listeners[type] = this.listeners[type] || []
            this.listeners[type].push(fn)
        },
        dispatchEvent(type) {
            for (const fn of this.listeners[type] || []) {
                fn()
            }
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
    const match = selector.match(/^\[([^=\]]+)="([^"]+)"\]$/)
    const results = []
    const walk = (node) => {
        for (const child of node.children) {
            if (match && child.getAttribute(match[1]) === match[2]) {
                results.push(child)
            }
            walk(child)
        }
    }
    walk(root)
    return results
}
