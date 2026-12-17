import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createEl({ id = '', component = null, attrs = {} } = {}) {
    const attrMap = new Map(Object.entries(attrs).filter(([, value]) => value != null))
    if (component) {
        attrMap.set('data-component', component)
    }
    const listeners = new Map()
    let hidden = attrMap.has('hidden')

    const el = {
        id,
        parent: null,
        children: [],
        disabled: attrMap.get('disabled') === 'disabled',
        popoverOpen: false,
        shown: 0,
        hiddenCalls: 0,
        style: {
            removeProperty() {},
        },
        appendChild(child) {
            child.parent = el
            el.children.push(child)
            return child
        },
        contains(node) {
            let current = node
            while (current) {
                if (current === el) {
                    return true
                }
                current = current.parent
            }
            return false
        },
        getAttribute(name) {
            return attrMap.has(name) ? attrMap.get(name) : null
        },
        setAttribute(name, value) {
            attrMap.set(name, String(value))
            if (name === 'hidden') {
                hidden = true
            }
        },
        removeAttribute(name) {
            attrMap.delete(name)
            if (name === 'hidden') {
                hidden = false
            }
        },
        hasAttribute(name) {
            return attrMap.has(name)
        },
        get hidden() {
            return hidden
        },
        set hidden(value) {
            hidden = !!value
            if (hidden) {
                attrMap.set('hidden', '')
            } else {
                attrMap.delete('hidden')
            }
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
        click() {
            const event = { type: 'click', preventDefault() {} }
            for (const fn of listeners.get('click') ?? []) {
                fn(event)
            }
        },
        matches(selector) {
            return selector === ':popover-open' && el.popoverOpen
        },
        showPopover() {
            el.popoverOpen = true
            el.shown += 1
        },
        hidePopover() {
            el.popoverOpen = false
            el.hiddenCalls += 1
        },
        querySelector(selector) {
            const found = []
            const walk = (node) => {
                for (const child of node.children) {
                    if (matches(child, selector)) {
                        found.push(child)
                    }
                    walk(child)
                }
            }
            walk(el)
            return found[0] ?? null
        },
    }

    return el
}

function matches(el, selector) {
    const component = selector.match(/^\[data-component="([^"]+)"\]$/)
    if (component) {
        return el.getAttribute('data-component') === component[1]
    }
    if (selector.startsWith('#')) {
        return el.id === selector.slice(1)
    }
    return false
}

function mountGroup({ layout, disabled = false }) {
    const root = createEl({ component: 'ViewsTheme:Filter:Group' })
    const toggleAttrs = {
        'aria-expanded': 'false',
        'aria-controls': 'group-1',
    }
    if (layout === 'bar' && !disabled) {
        toggleAttrs.popovertarget = 'group-1'
        toggleAttrs['aria-haspopup'] = 'dialog'
    }
    if (disabled) {
        toggleAttrs.disabled = 'disabled'
    }
    const toggle = createEl({
        component: 'ViewsTheme:Filter:Group:Toggle',
        attrs: toggleAttrs,
    })
    const bodyAttrs = { id: 'group-1' }
    if (layout === 'bar') {
        bodyAttrs.popover = 'auto'
    } else {
        bodyAttrs.hidden = ''
    }
    const body = createEl({ id: 'group-1', attrs: bodyAttrs })
    root.appendChild(toggle)
    root.appendChild(body)

    return { root, toggle, body }
}

describe('Filter:Group popover and accordion', () => {
    let FilterGroup
    const listeners = new Map()

    beforeEach(async () => {
        listeners.clear()
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.CSS = { escape: (value) => value }
        globalThis.window = {
            Shopware: {
                on(eventName, fn) {
                    const list = listeners.get(eventName) ?? []
                    list.push(fn)
                    listeners.set(eventName, list)
                },
                off(eventName, fn) {
                    const list = listeners.get(eventName)
                    if (list) {
                        listeners.set(eventName, list.filter((item) => item !== fn))
                    }
                },
            },
        }

        const mod = await import('../../../src/Resources/views/components/Filter/Group.js')
        FilterGroup = mod.default
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.window
        delete globalThis.CSS
    })

    it('keeps a closed bar body on the popover and drops hidden', () => {
        const { root, toggle, body } = mountGroup({ layout: 'bar' })
        const group = new FilterGroup(root, { layout: 'bar' })
        group.init()

        assert.equal(body.getAttribute('popover'), 'auto')
        assert.equal(body.hidden, false)
        assert.equal(toggle.getAttribute('popovertarget'), 'group-1')
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')
        assert.equal(body.shown, 0)
    })

    it('opens only the bar body that is marked open', () => {
        const { root, body } = mountGroup({ layout: 'bar' })
        const group = new FilterGroup(root, { layout: 'bar', open: true })
        group.init()

        assert.equal(body.shown, 1)
        assert.equal(body.popoverOpen, true)
    })

    it('hides a closed stacked body and toggles hidden without a popover', () => {
        const { root, toggle, body } = mountGroup({ layout: 'stacked' })
        const group = new FilterGroup(root, { layout: 'stacked' })
        group.init()

        assert.equal(body.hasAttribute('popover'), false)
        assert.equal(body.hidden, true)
        assert.equal(toggle.getAttribute('popovertarget'), null)
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')

        toggle.click()
        assert.equal(body.hidden, false)
        assert.equal(toggle.getAttribute('aria-expanded'), 'true')

        toggle.click()
        assert.equal(body.hidden, true)
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')

        toggle.click()
        group.close()
        assert.equal(body.hidden, true)
        assert.equal(toggle.getAttribute('aria-expanded'), 'false')
    })

    it('closes an open bar popover through hidePopover', () => {
        const { root, toggle, body } = mountGroup({ layout: 'bar', open: true })
        const group = new FilterGroup(root, { layout: 'bar', open: true })
        group.init()

        group.close()
        assert.equal(body.hiddenCalls, 1)
        assert.equal(body.popoverOpen, false)
        assert.equal(toggle.getAttribute('popovertarget'), 'group-1')
    })
})
