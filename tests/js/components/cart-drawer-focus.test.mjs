import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

/**
 * Small DOM so Cart:Drawer:Action, Drawer and Close can run together.
 * `Element` is real enough for `contains` / focus checks in the action.
 */
globalThis.Element = class Element {}

globalThis.KeyboardEvent = class KeyboardEvent {
    constructor(type, init = {}) {
        this.type = type
        this.defaultPrevented = false
        Object.assign(this, init)
    }

    preventDefault() {
        this.defaultPrevented = true
    }
}

globalThis.ShopwareComponent = class ShopwareComponent {
    constructor(el, options = {}) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}

const DRAWER_HTML = `
<div id="vi-cart-drawer" data-component="ViewsTheme:Drawer" role="dialog" tabindex="-1">
    <button type="button" data-component="ViewsTheme:Close" data-component-options='{"targetComponentName":"ViewsTheme:Drawer"}'>Close</button>
    <a href="/checkout/cart">Cart</a>
</div>`

function parseAttrs(text) {
    const attrs = {}
    const re = /([^\s=]+)(?:=(?:"([^"]*)"|'([^']*)'|(\S+)))?/g
    let match = re.exec(text)
    while (match) {
        if (match[1] !== '/') {
            attrs[match[1]] = match[2] ?? match[3] ?? match[4] ?? ''
        }
        match = re.exec(text)
    }
    return attrs
}

function parseHtml(html) {
    const fragment = createEl('#fragment')
    const stack = [fragment]
    const re = /<!--[\s\S]*?-->|<(\/?)([a-zA-Z][\w:-]*)([^>]*)>|([^<]+)/g
    let match = re.exec(html)
    while (match) {
        const closing = match[1] === '/'
        const tag = match[2]?.toLowerCase()
        if (tag && closing) {
            if (stack.length > 1) {
                stack.pop()
            }
        } else if (tag) {
            const el = createEl(tag, parseAttrs(match[3].replace(/\/\s*$/, '')))
            stack[stack.length - 1].appendChild(el)
            const selfClosing = /\/\s*$/.test(match[3]) || ['input', 'br', 'img'].includes(tag)
            if (!selfClosing) {
                stack.push(el)
            }
        }
        match = re.exec(html)
    }
    return fragment.children[0] ?? null
}

function matches(el, selector) {
    if (!el?.tag) {
        return false
    }
    if (selector.startsWith('#')) {
        return el.id === selector.slice(1)
    }
    const onlyAttr = selector.match(/^\[([^\]]+)\]$/)
    if (onlyAttr) {
        const [name, value] = splitAttr(onlyAttr[1])
        return value === undefined ? el.getAttribute(name) != null : el.getAttribute(name) === value
    }
    const tagAttr = selector.match(/^([a-z]+)\[([^\]]+)\]$/)
    if (tagAttr) {
        if (el.tag !== tagAttr[1]) {
            return false
        }
        const [name, value] = splitAttr(tagAttr[2])
        return value === undefined ? el.getAttribute(name) != null : el.getAttribute(name) === value
    }
    return el.tag === selector
}

function splitAttr(raw) {
    const eq = raw.indexOf('=')
    if (eq === -1) {
        return [raw, undefined]
    }
    let value = raw.slice(eq + 1).trim()
    if ((value.startsWith('"') && value.endsWith('"')) || (value.startsWith("'") && value.endsWith("'"))) {
        value = value.slice(1, -1)
    }
    return [raw.slice(0, eq), value]
}

function queryAll(root, selector) {
    const results = []
    const walk = (node) => {
        for (const child of node.children ?? []) {
            if (matches(child, selector)) {
                results.push(child)
            }
            walk(child)
        }
    }
    walk(root)
    return results
}

function createEl(tag, attrs = {}) {
    const attrMap = new Map(Object.entries(attrs))
    const listeners = new Map()
    const classes = new Set((attrs.class ?? '').split(/\s+/).filter(Boolean))

    const el = Object.assign(new Element(), {
        tag,
        id: attrs.id ?? '',
        parent: null,
        children: [],
        inert: false,
        disabled: false,
        dataset: {},
        offsetHeight: 48,
        offsetWidth: 320,
        _attrs: attrMap,
        classList: {
            add(...names) {
                names.forEach((name) => classes.add(name))
            },
            remove(...names) {
                names.forEach((name) => classes.delete(name))
            },
            toggle(name, force) {
                const on = force === undefined ? !classes.has(name) : Boolean(force)
                if (on) {
                    classes.add(name)
                } else {
                    classes.delete(name)
                }
                return on
            },
            contains(name) {
                return classes.has(name)
            },
        },
        appendChild(child) {
            child.parent = el
            el.children.push(child)
            return child
        },
        remove() {
            if (!el.parent) {
                return
            }
            el.parent.children = el.parent.children.filter((child) => child !== el)
            el.parent = null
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
            if (name === 'id') {
                el.id = String(value)
            }
        },
        removeAttribute(name) {
            attrMap.delete(name)
        },
        closest(selector) {
            let current = el
            while (current) {
                if (matches(current, selector)) {
                    return current
                }
                current = current.parent
            }
            return null
        },
        querySelector(selector) {
            return queryAll(el, selector)[0] ?? null
        },
        querySelectorAll(selector) {
            return queryAll(el, selector)
        },
        addEventListener(type, fn) {
            const list = listeners.get(type) ?? []
            list.push(fn)
            listeners.set(type, list)
        },
        removeEventListener(type, fn) {
            listeners.set(type, (listeners.get(type) ?? []).filter((item) => item !== fn))
        },
        dispatchEvent(event) {
            event.target ??= el
            const chain = []
            let current = el
            while (current) {
                chain.push(current)
                current = current.parent
            }
            for (const node of chain) {
                for (const fn of node._listeners?.get(event.type) ?? []) {
                    fn(event)
                }
            }
            if (el !== document) {
                for (const fn of document._listeners?.get(event.type) ?? []) {
                    fn(event)
                }
            }
        },
        focus() {
            document.activeElement = el
        },
        _listeners: listeners,
    })

    Object.defineProperty(el, 'isConnected', {
        get() {
            let current = el
            while (current) {
                if (current === document.body) {
                    return true
                }
                current = current.parent
            }
            return false
        },
    })

    return el
}

function cloneTree(node) {
    const attrs = {}
    for (const [key, value] of node._attrs ?? []) {
        attrs[key] = value
    }
    const copy = createEl(node.tag, attrs)
    for (const child of node.children ?? []) {
        copy.appendChild(cloneTree(child))
    }
    return copy
}

function clickEvent(target) {
    return {
        type: 'click',
        target,
        button: 0,
        ctrlKey: false,
        metaKey: false,
        shiftKey: false,
        defaultPrevented: false,
        preventDefault() {
            this.defaultPrevented = true
        },
    }
}

function keyEvent(key, extras = {}) {
    return new KeyboardEvent('keydown', {
        key,
        shiftKey: false,
        ...extras,
    })
}

function isFocusable(el) {
    const tabindex = el.getAttribute('tabindex')
    if (tabindex != null && String(tabindex).startsWith('-')) {
        return false
    }
    if (el.disabled) {
        return false
    }
    if (el.tag === 'button' || el.tag === 'input' || el.tag === 'select' || el.tag === 'textarea') {
        return true
    }
    return el.tag === 'a' && el.getAttribute('href') != null
}

function installDom() {
    const documentListeners = new Map()
    const body = createEl('body')
    body.style = {}
    const focusMap = new Map()
    const focused = []

    globalThis.ResizeObserver = class {
        observe() {}
        disconnect() {}
    }

    globalThis.matchMedia = () => ({ matches: true })
    globalThis.getComputedStyle = () => ({ getPropertyValue: () => '' })
    globalThis.cancelAnimationFrame = () => {}
    globalThis.requestAnimationFrame = (fn) => {
        fn()
        return 1
    }

    function findById(node, id) {
        if (node.id === id) {
            return node
        }
        for (const child of node.children ?? []) {
            const found = findById(child, id)
            if (found) {
                return found
            }
        }
        return null
    }

    globalThis.document = {
        body,
        activeElement: body,
        documentElement: body,
        _listeners: documentListeners,
        createElement(tag) {
            if (tag !== 'template') {
                return createEl(tag)
            }
            const template = createEl('template')
            let root = null
            Object.defineProperty(template, 'innerHTML', {
                configurable: true,
                set(value) {
                    root = parseHtml(value)
                },
                get() {
                    return ''
                },
            })
            template.content = {
                get firstElementChild() {
                    return root
                },
            }
            return template
        },
        getElementById(id) {
            return findById(body, id)
        },
        importNode(node) {
            return cloneTree(node)
        },
        addEventListener(type, fn) {
            const list = documentListeners.get(type) ?? []
            list.push(fn)
            documentListeners.set(type, list)
        },
        removeEventListener(type, fn) {
            documentListeners.set(type, (documentListeners.get(type) ?? []).filter((item) => item !== fn))
        },
        dispatchEvent(event) {
            for (const fn of documentListeners.get(event.type) ?? []) {
                fn(event)
            }
        },
        querySelector(selector) {
            return queryAll(body, selector)[0] ?? null
        },
        querySelectorAll(selector) {
            return queryAll(body, selector)
        },
    }

    body.focus = () => {
        document.activeElement = body
    }

    globalThis.window = {
        location: new URL('https://shop.test/'),
        matchMedia: globalThis.matchMedia,
        focusHandler: {
            saveFocusState(key, el = document.activeElement) {
                focusMap.set(key, el)
            },
            resumeFocusState(key, options = {}) {
                this.setFocus(focusMap.get(key), options)
            },
            setFocus(el, options) {
                focused.push({ el, options })
                el?.focus?.(options)
            },
            getFirstFocusableElement(root) {
                return this.getFocusableElements(root)[0] ?? null
            },
            getFocusableElements(root) {
                const found = []
                const walk = (node) => {
                    for (const child of node.children ?? []) {
                        if (isFocusable(child)) {
                            found.push(child)
                        }
                        walk(child)
                    }
                }
                walk(root)
                return found
            },
        },
    }

    return { body, focused }
}

function installShopware(components) {
    const listeners = new Map()
    const instances = new Map()

    const bucket = (el) => {
        let map = instances.get(el)
        if (!map) {
            map = new Map()
            instances.set(el, map)
        }
        return map
    }

    window.Shopware = {
        on(name, fn) {
            const list = listeners.get(name) ?? []
            list.push(fn)
            listeners.set(name, list)
        },
        off(name, fn) {
            listeners.set(name, (listeners.get(name) ?? []).filter((item) => item !== fn))
        },
        emit(name, ...args) {
            for (const fn of [...(listeners.get(name) ?? [])]) {
                fn(...args)
            }
        },
        emitQueued(name, ...args) {
            queueMicrotask(() => this.emit(name, ...args))
        },
        callMethod(name, method, ...args) {
            for (const map of instances.values()) {
                const instance = map.get(name)
                if (instance && typeof instance[method] === 'function') {
                    instance[method](...args)
                }
            }
        },
        async getComponent(name) {
            return components[name] ?? null
        },
        initializeComponentOnElement(name, Component, el) {
            const existing = this.getComponentInstanceByElement(name, el)
            if (existing) {
                return existing
            }
            let options = {}
            const raw = el.getAttribute('data-component-options')
            if (raw) {
                try {
                    options = JSON.parse(raw)
                } catch {
                    options = {}
                }
            }
            const instance = new Component(el, options)
            instance.init()
            bucket(el).set(name, instance)
            return instance
        },
        getComponentInstanceByElement(name, el) {
            return instances.get(el)?.get(name) ?? null
        },
    }
}

async function settle() {
    await new Promise((resolve) => setTimeout(resolve, 0))
}

describe('Dialog focus and lifecycle', () => {
    let CartDrawerAction
    let NavigationDrawerAction
    let FilterDrawerAction
    let Drawer
    let Close

    beforeEach(async () => {
        ;({ default: CartDrawerAction } = await import(
            '../../../src/Resources/views/components/Cart/Drawer/Action.js'
        ))
        ;({ default: NavigationDrawerAction } = await import(
            '../../../src/Resources/views/components/Navigation/Drawer/Action.js'
        ))
        ;({ default: FilterDrawerAction } = await import(
            '../../../src/Resources/views/components/Filter/Drawer/Action.js'
        ))
        ;({ default: Drawer } = await import('../../../src/Resources/views/components/Drawer.js'))
        ;({ default: Close } = await import('../../../src/Resources/views/components/Close.js'))
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
        delete globalThis.ResizeObserver
        delete globalThis.matchMedia
        delete globalThis.getComputedStyle
        delete globalThis.cancelAnimationFrame
        delete globalThis.requestAnimationFrame
    })

    /**
     * @param {{ body: Element }} dom
     */
    function mountAction(dom) {
        installShopware({
            'ViewsTheme:Drawer': Drawer,
            'ViewsTheme:Close': Close,
        })

        const template = document.createElement('template')
        template.setAttribute('id', 'vi-cart-drawer-template')
        template.innerHTML = DRAWER_HTML
        dom.body.appendChild(template)

        const actionEl = createEl('button', { type: 'button' })
        dom.body.appendChild(actionEl)

        const action = new CartDrawerAction(actionEl, {
            templateId: 'vi-cart-drawer-template',
            openOnActions: ['add'],
        })
        action.init()

        return { actionEl, action }
    }

    for (const name of ['Navigation', 'Filter', 'Address']) {
        it(`moves focus into the ${name} dialog and returns it to its own trigger`, async (t) => {
            const { body, focused } = installDom()
            const { default: Modal } = await import('../../../src/Resources/views/components/Modal.js')
            const { default: AddressAction } = await import('../../../src/Resources/views/components/Address/Manager/Action.js')
            installShopware({ 'ViewsTheme:Drawer': Drawer, 'ViewsTheme:Modal': Modal })
            const Action = { Navigation: NavigationDrawerAction, Filter: FilterDrawerAction, Address: AddressAction }[name]
            const html = name === 'Address'
                ? '<div data-component="ViewsTheme:Address:Manager"><div role="dialog" tabindex="-1" data-component="ViewsTheme:Modal"></div></div>'
                : `<div id="vi-${name.toLowerCase()}-drawer" role="dialog" tabindex="-1" data-component="ViewsTheme:Drawer"></div>`
            t.mock.method(globalThis, 'fetch', async () => new Response(html))
            const trigger = body.appendChild(createEl('button'))
            const action = new Action(trigger, { drawerUrl: '/drawer', managerUrl: '/manager' })
            action.init()
            trigger.focus()
            await action.open()

            const dialog = document.querySelector('[role="dialog"]')
            assert.ok(dialog)
            assert.equal(document.activeElement, dialog)
            document.dispatchEvent(keyEvent('Escape'))
            await settle()
            assert.equal(dialog.isConnected, false)
            assert.equal(document.activeElement, trigger)
            assert.deepEqual(focused.map(({ options }) => options.preventScroll), [true, true])
            action.destroy()
        })
    }

    it('restores only the opener of the closed modal', async () => {
        const { body } = installDom()
        const { default: Modal } = await import('../../../src/Resources/views/components/Modal.js')
        const { default: ModalOpen } = await import('../../../src/Resources/views/components/Modal/Open.js')
        installShopware({})
        const dialog = body.appendChild(createEl('div', { id: 'details', tabindex: '-1' }))
        window.Shopware.initializeComponentOnElement('ViewsTheme:Modal', Modal, dialog)
        const trigger = body.appendChild(createEl('button'))
        const other = body.appendChild(createEl('button'))
        for (const button of [trigger, other]) {
            new ModalOpen(button, { modalId: dialog.id }).init()
        }
        trigger.dispatchEvent(clickEvent(trigger))
        assert.equal(document.activeElement, dialog)
        window.Shopware.emit('ViewsTheme:Modal:Close', { el: other })
        assert.equal(document.activeElement, dialog)
        document.dispatchEvent(keyEvent('Escape'))
        await settle()
        assert.equal(document.activeElement, trigger)
    })

    for (const name of ['Drawer', 'Modal']) {
        for (const method of ['close', 'destroy']) {
            it(`cancels the ${name} opening frame on immediate ${method}`, async (t) => {
                const { body } = installDom()
                installShopware({})
                const { default: Dialog } = await import(`../../../src/Resources/views/components/${name}.js`)
                const dialog = new Dialog(body.appendChild(createEl('div')))
                dialog.init()
                let frame
                t.mock.method(globalThis, 'requestAnimationFrame', (fn) => {
                    frame = fn
                    return 42
                })
                const cancel = t.mock.method(globalThis, 'cancelAnimationFrame')
                dialog.open()
                dialog[method]()
                assert.deepEqual(cancel.mock.calls[0].arguments, [42])
                frame()
                assert.equal(dialog.el.getAttribute('data-open'), 'false')
            })
        }
    }

    it('removes a cloned shell when the drawer component cannot mount', async (t) => {
        const { action } = mountAction(installDom())
        t.mock.method(window.Shopware, 'getComponent', async () => null)
        const error = t.mock.method(console, 'error', () => {})
        await action.open()
        assert.equal(error.mock.callCount(), 1)
        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(action._drawerEl, null)
    })

    it('moves focus into the drawer from the header button and returns it on Escape', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })

        const close = drawer.querySelector('button')
        const cartLink = drawer.querySelector('a')

        const into = keyEvent('Tab')
        document.dispatchEvent(into)
        assert.equal(into.defaultPrevented, true)
        assert.equal(document.activeElement, close)

        drawer.focus()
        const backFromShell = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(backFromShell)
        assert.equal(backFromShell.defaultPrevented, true)
        assert.equal(document.activeElement, cartLink)

        cartLink.focus()
        const tab = keyEvent('Tab')
        document.dispatchEvent(tab)
        assert.equal(tab.defaultPrevented, true)
        assert.equal(document.activeElement, close)

        close.focus()
        const shiftTab = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(shiftTab)
        assert.equal(shiftTab.defaultPrevented, true)
        assert.equal(document.activeElement, cartLink)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })
    })

    it('returns focus to the header button when the close button closes the drawer', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        const close = drawer.querySelector('button')
        close.focus()
        close.dispatchEvent(clickEvent(close))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
    })

    it('moves focus into the drawer after add-to-cart and returns it to that button', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)
        const addButton = createEl('button', { type: 'submit' })
        dom.body.appendChild(addButton)

        addButton.focus()
        window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true, action: 'add' })
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.notEqual(document.activeElement, actionEl)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, addButton)
    })

    it('returns focus to the header button when the add-to-cart button was re-rendered', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)
        const addButton = createEl('button', { type: 'submit' })
        dom.body.appendChild(addButton)

        addButton.focus()
        window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true, action: 'add' })
        await settle()

        assert.equal(document.activeElement, document.querySelector('#vi-cart-drawer'))

        addButton.remove()
        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
    })

    it('does not move focus to the menu or filter button when the cart drawer closes', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        const navEl = createEl('button', { type: 'button', 'aria-expanded': 'false' })
        const filterEl = createEl('button', { type: 'button', 'aria-expanded': 'false' })
        dom.body.appendChild(navEl)
        dom.body.appendChild(filterEl)
        new NavigationDrawerAction(navEl, { drawerUrl: 'https://shop.test/vi/navigation' }).init()
        new FilterDrawerAction(filterEl, { drawerUrl: 'https://shop.test/vi/filter' }).init()

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        assert.equal(actionEl.getAttribute('aria-expanded'), 'true')
        assert.equal(navEl.getAttribute('aria-expanded'), 'false')
        assert.equal(filterEl.getAttribute('aria-expanded'), 'false')

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.notEqual(document.activeElement, navEl)
        assert.notEqual(document.activeElement, filterEl)
        assert.equal(navEl.getAttribute('aria-expanded'), 'false')
        assert.equal(filterEl.getAttribute('aria-expanded'), 'false')
    })
})
