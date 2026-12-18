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
        closest(selector) {
            let current = this
            while (current) {
                if (matches(current, selector)) {
                    return current
                }
                current = current.parent
            }
            return null
        },
        contains(node) {
            let current = node
            while (current) {
                if (current === this) {
                    return true
                }
                current = current.parent
            }
            return false
        },
        focus() {
            this.focused = true
            if (globalThis.document) {
                globalThis.document.activeElement = this
            }
        },
        addEventListener(type, fn, capture = false) {
            const list = this.listeners.get(type) ?? []
            list.push({ fn, capture: capture === true || capture?.capture === true })
            this.listeners.set(type, list)
        },
        removeEventListener(type, fn, capture = false) {
            const useCapture = capture === true || capture?.capture === true
            this.listeners.set(type, (this.listeners.get(type) ?? []).filter((item) => item.fn !== fn || item.capture !== useCapture))
        },
        dispatchEvent(event) {
            event.target = this
            event.preventDefault = () => {
                event.defaultPrevented = true
            }
            const path = []
            let current = this
            while (current) {
                path.push(current)
                current = current.parent
            }
            for (let index = path.length - 1; index >= 0; index -= 1) {
                for (const listener of path[index].listeners?.get(event.type) ?? []) {
                    if (listener.capture) {
                        listener.fn(event)
                    }
                }
            }
            for (const node of path) {
                for (const listener of node.listeners?.get(event.type) ?? []) {
                    if (!listener.capture) {
                        listener.fn(event)
                    }
                }
                if (event.bubbles === false) {
                    break
                }
            }
            return true
        },
    })

    el.listeners = new Map()

    Object.defineProperty(el, 'childNodes', {
        get() {
            return this.children
        },
    })
    Object.defineProperty(el, 'hidden', {
        get() {
            return attrMap.has('hidden')
        },
        set(value) {
            if (value) {
                attrMap.set('hidden', '')
            } else {
                attrMap.delete('hidden')
            }
        },
    })
    Object.defineProperty(el, 'textContent', {
        get() {
            return this._text ?? ''
        },
        set(value) {
            this._text = value == null ? '' : String(value)
        },
    })

    return el
}

function matches(node, selector) {
    if (!node?.tag) {
        return false
    }

    if (selector.startsWith('#')) {
        return node.getAttribute('id') === selector.slice(1)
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
        const trigger = createEl('button', { 'data-component': 'ViewsTheme:Modal:Open' })
        const modal = createEl('div', { 'data-component': 'ViewsTheme:Modal', tabindex: '-1', id: 'garan-1' })
        const body = createEl('div', { id: 'garan-1-body' })
        modal.appendChild(body)
        root.appendChild(trigger)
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

        const component = new GaranLabel(root, {
            mode: 'modal',
            url,
            bodyId: 'garan-1-body',
        })
        component.init()

        return { root, trigger, modal, body, component, requests }
    }

    function mountInline() {
        const preview = createEl('div', { id: 'preview' })
        const previewButton = createEl('button', { id: 'preview-button' })
        const graphic = createEl('svg')
        previewButton.appendChild(graphic)
        preview.appendChild(previewButton)
        const full = createEl('div', { id: 'full', hidden: '' })
        const toggle = createEl('button', { id: 'toggle', 'aria-expanded': 'false' })
        const text = createEl('span', { id: 'text' })
        text.textContent = 'Show GARAN label'
        toggle.appendChild(text)

        const root = createEl('div')
        root.appendChild(preview)
        root.appendChild(full)
        root.appendChild(toggle)

        const component = new GaranLabel(root, {
            mode: 'inline',
            previewId: 'preview',
            previewButtonId: 'preview-button',
            fullId: 'full',
            toggleId: 'toggle',
            textId: 'text',
            showText: 'Show GARAN label',
            hideText: 'Hide GARAN label',
        })
        component.init()

        return { preview, previewButton, graphic, full, toggle, text, component }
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

        await window.Shopware.emit('ViewsTheme:Modal:Close', { el: modal })
        assert.equal(body.children.length, 0)
    })

    it('moves focus into the line-item modal and returns it when that modal closes', async () => {
        const focused = []
        window.focusHandler = {
            saved: null,
            saveFocusState(key, el) {
                this.saved = { key, el }
            },
            setFocus(el) {
                focused.push(el)
                el.focus()
            },
            resumeFocusState(key) {
                assert.equal(key, this.saved.key)
                this.setFocus(this.saved.el)
            },
        }

        const { default: ModalOpen } = await import('../../../src/Resources/views/components/Modal/Open.js')
        const { trigger, modal } = mount()
        modal.id = modal.getAttribute('id')
        document.getElementById = (id) => id === modal.id ? modal : null
        window.Shopware.getComponentInstanceByElement = () => ({ open() {} })
        new ModalOpen(trigger, { modalId: modal.id }).init()
        trigger.dispatchEvent({ type: 'click', bubbles: true })

        await window.Shopware.emit('ViewsTheme:Modal:Open', { el: modal })
        assert.equal(focused.at(-1), modal)

        const other = createEl('div', { 'data-component': 'ViewsTheme:Modal' })
        await window.Shopware.emit('ViewsTheme:Modal:Close', { el: other })
        assert.equal(focused.at(-1), modal)

        await window.Shopware.emit('ViewsTheme:Modal:Close', { el: modal })
        assert.deepEqual(focused, [modal, trigger])
    })

    it('expands the product-page label inline and focuses the toggle from the graphic', () => {
        const { preview, previewButton, graphic, full, toggle, text } = mountInline()

        assert.equal(full.hidden, true)
        assert.equal(preview.hidden, false)
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')

        text.dispatchEvent({ type: 'click', bubbles: true })
        assert.equal(toggle.getAttribute('aria-expanded'), 'true')
        assert.equal(text.textContent, 'Hide GARAN label')
        assert.equal(full.hidden, false)
        assert.equal(preview.hidden, true)

        text.dispatchEvent({ type: 'click', bubbles: true })
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')
        assert.equal(text.textContent, 'Show GARAN label')
        assert.equal(full.hidden, true)
        assert.equal(preview.hidden, false)

        graphic.dispatchEvent({ type: 'click', bubbles: true })
        assert.equal(toggle.getAttribute('aria-expanded'), 'true')
        assert.equal(text.textContent, 'Hide GARAN label')
        assert.equal(document.activeElement, toggle)
        assert.equal(previewButton.focused, undefined)
    })
})
