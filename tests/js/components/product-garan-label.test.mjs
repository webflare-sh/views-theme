import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

globalThis.Element = class Element {}

globalThis.ShopwareComponent = class ShopwareComponent {
    constructor(el, options = {}) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}

function createEl(tag, attrs = {}) {
    const attrMap = new Map(Object.entries(attrs).map(([key, value]) => [key, String(value)]))

    const el = Object.assign(new Element(), {
        tag,
        parent: null,
        children: [],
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
            child.parent = this
            child.isConnected = this.isConnected
            this.children.push(child)
            return child
        },
        remove() {
            if (!this.parent) {
                return
            }
            this.parent.children = this.parent.children.filter((child) => child !== this)
            this.parent = null
            this.isConnected = false
        },
        replaceChildren(...nodes) {
            for (const child of this.children) {
                child.parent = null
                child.isConnected = false
            }
            this.children = []
            for (const node of nodes) {
                if (!node) {
                    continue
                }
                if (node.isFragment) {
                    for (const child of [...node.children]) {
                        this.appendChild(child)
                    }
                    continue
                }
                this.appendChild(node)
            }
        },
        querySelector(selector) {
            return this.querySelectorAll(selector)[0] ?? null
        },
        querySelectorAll(selector) {
            const results = []
            const walk = (nodes) => {
                for (const node of nodes) {
                    if (matches(node, selector)) {
                        results.push(node)
                    }
                    walk(node.children ?? [])
                }
            }
            walk(this.children)
            return results
        },
    })

    Object.defineProperty(el, 'childNodes', {
        get() {
            return this.children
        },
    })

    return el
}

function matches(node, selector) {
    if (!node?.tag) {
        return false
    }

    if (/^[a-z][\w:-]*$/i.test(selector)) {
        return node.tag === selector.toLowerCase()
    }

    if (selector.startsWith('.')) {
        const className = node.getAttribute('class') ?? ''
        return className.split(/\s+/).includes(selector.slice(1))
    }

    const attr = selector.match(/^\[([a-z0-9-]+)="([^"]*)"\]$/i)
    if (!attr) {
        return false
    }

    return node.getAttribute(attr[1]) === attr[2]
}

function parseHtml(html) {
    const fragment = createEl('#fragment')
    fragment.isFragment = true
    const stack = [fragment]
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
            const attrs = {}
            const attrRe = /([^\s=]+)(?:=(?:"([^"]*)"|'([^']*)'))?/g
            let attr = attrRe.exec(match[3])
            while (attr) {
                if (attr[1] !== '/') {
                    attrs[attr[1]] = attr[2] ?? attr[3] ?? ''
                }
                attr = attrRe.exec(match[3])
            }
            const el = createEl(tag, attrs)
            stack[stack.length - 1].appendChild(el)
            const selfClosing = /\/\s*$/.test(match[3]) || ['input', 'br', 'img'].includes(tag)
            if (!selfClosing) {
                stack.push(el)
            }
        }
        match = re.exec(html)
    }

    return fragment
}

function installDocument() {
    globalThis.document = {
        createElement(tag) {
            const el = createEl(tag)
            if (tag === 'template') {
                el.content = createEl('#fragment')
                el.content.isFragment = true
                Object.defineProperty(el, 'innerHTML', {
                    set(value) {
                        const parsed = parseHtml(String(value))
                        el.content.replaceChildren(...parsed.children)
                    },
                })
            }
            return el
        },
    }
}

function installShopware() {
    const listeners = new Map()

    globalThis.window = {
        Shopware: {
            on(name, fn) {
                const list = listeners.get(name) ?? []
                list.push(fn)
                listeners.set(name, list)
            },
            off(name, fn) {
                listeners.set(name, (listeners.get(name) ?? []).filter((item) => item !== fn))
            },
            async emit(name, payload) {
                const fns = [...(listeners.get(name) ?? [])]
                await Promise.all(fns.map((fn) => fn(payload)))
            },
        },
    }
}

const RESPONSE = `
<div class="js-pseudo-modal-template-title-element">GARAN label</div>
<a href="https://example.test/your-europe"><svg><tspan>3</tspan></svg><span>Your Europe</span></a>
`

describe('Product:GaranLabel', { concurrency: 1 }, () => {
    let GaranLabel

    beforeEach(async () => {
        installDocument()
        installShopware()
        ;({ default: GaranLabel } = await import('../../../src/Resources/views/components/Product/GaranLabel.js'))
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
    })

    function mount(url = '/frontend.product.garan-label/product-1') {
        const root = createEl('div')
        const modal = createEl('div', { 'data-component': 'ViewsTheme:Modal' })
        const body = createEl('div', { 'data-component': 'ViewsTheme:Product:GaranLabel:Body' })
        modal.appendChild(body)
        root.appendChild(modal)

        const requests = []
        globalThis.fetch = async (requestUrl) => {
            requests.push(String(requestUrl))
            return {
                ok: true,
                status: 200,
                text: async () => RESPONSE,
            }
        }

        const component = new GaranLabel(root, { url })
        component.init()

        return { root, modal, body, component, requests }
    }

    it('loads the route into the modal body and drops the pseudo-modal title', async () => {
        const { modal, body, requests } = mount()

        await window.Shopware.emit('ViewsTheme:Modal:Open', { el: modal })

        assert.deepEqual(requests, ['/frontend.product.garan-label/product-1'])
        assert.equal(body.getAttribute('aria-busy'), null)
        assert.equal(body.querySelector('.js-pseudo-modal-template-title-element'), null)
        assert.equal(body.querySelector('a')?.getAttribute('href'), 'https://example.test/your-europe')
        assert.ok(body.querySelector('svg'))
    })

    it('ignores a different modal and clears the body when its own modal closes', async () => {
        const { modal, body, requests } = mount()
        const other = createEl('div', { 'data-component': 'ViewsTheme:Modal' })

        await window.Shopware.emit('ViewsTheme:Modal:Open', { el: other })
        assert.deepEqual(requests, [])

        await window.Shopware.emit('ViewsTheme:Modal:Open', { el: modal })
        assert.equal(requests.length, 1)
        assert.ok(body.children.length > 0)

        window.Shopware.emit('ViewsTheme:Modal:Close', { el: modal })
        assert.equal(body.children.length, 0)
    })
})
