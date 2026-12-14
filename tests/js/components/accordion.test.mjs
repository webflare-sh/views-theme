import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

/**
 * Minimal DOM element supporting event bubbling, `closest('[data-component="..."]')`,
 * `querySelectorAll('[data-component="..."]')`, attributes, `inert`, and `focus`.
 */
function createEl({ id = '', component = null, attrs = {} } = {}) {
    const attrMap = new Map(Object.entries(attrs))
    if (component) {
        attrMap.set('data-component', component)
    }

    const listeners = new Map()

    const el = {
        id,
        parent: null,
        children: [],
        inert: false,
        focused: false,
        dataset: component ? { component } : {},
        appendChild(child) {
            child.parent = el
            el.children.push(child)
            return child
        },
        getAttribute(name) {
            return attrMap.has(name) ? attrMap.get(name) : null
        },
        setAttribute(name, value) {
            attrMap.set(name, String(value))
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
        dispatchEvent(event) {
            event.target ??= el
            let current = el
            while (current) {
                for (const fn of current._listeners.get(event.type) ?? []) {
                    fn(event)
                }
                current = current.parent
            }
        },
        closest(selector) {
            const match = selector.match(/^\[data-component="([^"]+)"\]$/)
            if (!match) {
                return null
            }
            const expected = match[1]
            let current = el
            while (current) {
                if (current.getAttribute('data-component') === expected) {
                    return current
                }
                current = current.parent
            }
            return null
        },
        querySelectorAll(selector) {
            const match = selector.match(/^\[data-component="([^"]+)"\]$/)
            if (!match) {
                return []
            }
            const expected = match[1]
            const results = []
            const walk = (node) => {
                for (const child of node.children) {
                    if (child.getAttribute('data-component') === expected) {
                        results.push(child)
                    }
                    walk(child)
                }
            }
            walk(el)
            return results
        },
        focus() {
            el.focused = true
        },
        _listeners: listeners,
    }

    return el
}

function createAccordionPair(idPrefix, { expanded = false } = {}) {
    const item = createEl({ component: 'ViewsTheme:Accordion:Item' })
    const header = createEl({
        id: `${idPrefix}-header`,
        component: 'ViewsTheme:Accordion:Header',
        attrs: {
            'aria-expanded': expanded ? 'true' : 'false',
            'aria-controls': `${idPrefix}-panel`,
        },
    })
    const panel = createEl({
        id: `${idPrefix}-panel`,
        component: 'ViewsTheme:Accordion:Panel',
        attrs: { 'aria-labelledby': `${idPrefix}-header` },
    })
    panel.inert = !expanded

    item.appendChild(header)
    item.appendChild(panel)

    return { item, header, panel }
}

describe('Accordion', () => {
    let Accordion
    let emitted

    beforeEach(async () => {
        emitted = []
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.window = {
            Shopware: {
                emit(eventName, payload) {
                    emitted.push({ eventName, payload })
                },
            },
        }

        const mod = await import('../../../src/Resources/views/components/Accordion.js')
        Accordion = mod.default
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.window
    })

    it('keeps nested accordions independent when toggling and navigating', () => {
        const outerEl = createEl({ component: 'ViewsTheme:Accordion' })
        const outerPair = createAccordionPair('outer', { expanded: true })
        outerEl.appendChild(outerPair.item)

        const innerEl = createEl({ component: 'ViewsTheme:Accordion' })
        const innerPair = createAccordionPair('inner', { expanded: false })
        innerEl.appendChild(innerPair.item)
        outerPair.panel.appendChild(innerEl)

        const outer = new Accordion(outerEl, { multiple: false, collapsible: true })
        const inner = new Accordion(innerEl, { multiple: false, collapsible: true })
        outer.init()
        inner.init()

        // Clicking the nested header opens only the inner panel and leaves the outer expanded.
        innerPair.header.dispatchEvent({
            type: 'click',
            preventDefault() {},
        })

        assert.equal(innerPair.header.getAttribute('aria-expanded'), 'true')
        assert.equal(innerPair.panel.inert, false)
        assert.equal(outerPair.header.getAttribute('aria-expanded'), 'true')
        assert.equal(outerPair.panel.inert, false)
        assert.equal(emitted.length, 1)
        assert.equal(emitted[0].payload.el, innerEl)

        // Clicking the nested header again collapses only the inner panel.
        innerPair.header.dispatchEvent({
            type: 'click',
            preventDefault() {},
        })

        assert.equal(innerPair.header.getAttribute('aria-expanded'), 'false')
        assert.equal(innerPair.panel.inert, true)
        assert.equal(outerPair.header.getAttribute('aria-expanded'), 'true')
        assert.equal(outerPair.panel.inert, false)

        // ArrowDown on the outer header does not jump focus into the nested accordion.
        outerPair.header.focused = false
        innerPair.header.focused = false
        outerPair.header.dispatchEvent({
            type: 'keydown',
            key: 'ArrowDown',
            preventDefault() {},
        })

        assert.equal(outerPair.header.focused, true)
        assert.equal(innerPair.header.focused, false)

        inner.destroy()
        outer.destroy()
    })
})
