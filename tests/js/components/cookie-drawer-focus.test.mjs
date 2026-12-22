import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

/**
 * Small DOM so Cookie:Bar, Cookie:Manager:Action and Drawer can run together.
 * `Element` is real enough for `eventEl` (`instanceof Element`).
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
<div id="vi-cookie-drawer" data-component="ViewsTheme:Drawer" role="dialog" tabindex="-1">
    <button type="button">Close</button>
    <button type="submit" name="action" value="save">Save</button>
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
        value: attrs.value ?? '',
        parent: null,
        children: [],
        inert: false,
        disabled: false,
        dataset: {},
        offsetHeight: 48,
        offsetWidth: 320,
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
    body.style = { paddingBottom: '6px' }
    const focusMap = new Map()
    const focused = []

    globalThis.ResizeObserver = class {
        observe() {}
        disconnect() {}
    }

    globalThis.matchMedia = () => ({ matches: true })
    globalThis.getComputedStyle = (el) => ({
        bottom: el.getAttribute('data-component') === 'ViewsTheme:Cookie:Bar' ? '16px' : 'auto',
        getPropertyValue: () => '',
    })
    globalThis.cancelAnimationFrame = () => {}
    globalThis.requestAnimationFrame = (fn) => {
        fn()
        return 1
    }

    globalThis.document = {
        cookie: '',
        body,
        activeElement: body,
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

    globalThis.window = Object.assign(new EventTarget(), {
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
    })

    globalThis.fetch = async (url) => {
        const href = String(url)
        const manager = href.includes('/vi/cookie/manager')
        return {
            ok: true,
            status: 200,
            text: async () => (manager ? DRAWER_HTML : ''),
            json: async () => ({
                hash: 'same',
                languageId: 'lang',
                elements: [{ cookie: 'optional', value: '1', isRequired: false }],
            }),
        }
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
        async getComponent(name) {
            return components[name] ?? null
        },
        initializeComponentOnElement(name, Component, el) {
            const existing = this.getComponentInstanceByElement(name, el)
            if (existing) {
                return existing
            }
            const instance = new Component(el)
            instance.init()
            bucket(el).set(name, instance)
            return instance
        },
        getComponentInstanceByElement(name, el) {
            return instances.get(el)?.get(name) ?? null
        },
    }

    return {
        register(name, el, instance) {
            bucket(el).set(name, instance)
        },
    }
}

async function settle() {
    await new Promise((resolve) => setTimeout(resolve, 0))
}

describe('Cookie drawer focus', () => {
    let CookieBar
    let CookieManagerAction
    let Drawer

    beforeEach(async () => {
        ;({ default: CookieBar } = await import('../../../src/Resources/views/components/Cookie/Bar.js'))
        ;({ default: CookieManagerAction } = await import(
            '../../../src/Resources/views/components/Cookie/Manager/Action.js'
        ))
        ;({ default: Drawer } = await import('../../../src/Resources/views/components/Drawer.js'))
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
        delete globalThis.ResizeObserver
        delete globalThis.matchMedia
        delete globalThis.getComputedStyle
        delete globalThis.cancelAnimationFrame
        delete globalThis.requestAnimationFrame
    })

    /**
     * @param {{ focused: { el: Element, options: object }[] }} dom
     */
    function mountPair(dom) {
        const shopware = installShopware({ 'ViewsTheme:Drawer': Drawer })
        const actionEl = createEl('button', {
            type: 'button',
            'data-component': 'ViewsTheme:Cookie:Manager:Action',
        })
        const barEl = createEl('section', {
            'data-component': 'ViewsTheme:Cookie:Bar',
            'data-visible': 'false',
        })
        const inner = barEl.appendChild(createEl('div'))
        inner.appendChild(createEl('div'))
        const actions = inner.appendChild(createEl('div'))
        actions.appendChild(actionEl)
        actions.appendChild(createEl('button', { type: 'button', name: 'action', value: 'deny' }))
        actions.appendChild(createEl('button', { type: 'button', name: 'action', value: 'accept' }))
        dom.body.appendChild(barEl)

        const action = new CookieManagerAction(actionEl, {
            managerUrl: 'https://shop.test/vi/cookie/manager',
            consentUrl: 'https://shop.test/vi/cookie/consent',
        })
        const bar = new CookieBar(barEl, {
            groupsUrl: 'https://shop.test/cookie/groups',
            linkHref: '/cookie/offcanvas',
            privacyUrl: 'https://shop.test/privacy',
        })
        action.init()
        bar.init()
        shopware.register('ViewsTheme:Cookie:Manager:Action', actionEl, action)

        return { actionEl, action, barEl, bar }
    }

    for (const choice of ['deny', 'accept']) {
        it(`applies the ${choice} action and restores padding without opening the drawer`, async () => {
            const dom = installDom()
            const { barEl } = mountPair(dom)
            const updates = []
            document.$emitter = { publish: (name, data) => updates.push([name, data.optional]) }

            const button = barEl.querySelector(`button[value="${choice}"]`)
            button.dispatchEvent(clickEvent(button))
            await settle()

            assert.deepEqual(updates, [['CookieConfiguration_Update', choice === 'accept']])
            assert.equal(barEl.dataset.visible, 'false')
            assert.equal(dom.body.style.paddingBottom, '6px')
            assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        })
    }

    it('does not move focus when the bar appears, then moves it into the drawer from the bar button', async () => {
        const dom = installDom()
        const { actionEl, bar } = mountPair(dom)
        await settle()

        assert.equal(bar.el.dataset.visible, 'true')
        assert.equal(dom.body.style.paddingBottom, '64px')
        assert.equal(document.activeElement, dom.body)
        assert.equal(dom.focused.length, 0)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(bar.el.dataset.visible, 'false')
        assert.equal(dom.body.style.paddingBottom, '6px')
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })

        const buttons = drawer.querySelectorAll('button')
        const into = keyEvent('Tab')
        document.dispatchEvent(into)
        assert.equal(into.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[0])

        drawer.focus()
        const backFromShell = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(backFromShell)
        assert.equal(backFromShell.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[buttons.length - 1])

        buttons[buttons.length - 1].focus()
        const tab = keyEvent('Tab')
        document.dispatchEvent(tab)
        assert.equal(tab.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[0])

        buttons[0].focus()
        const shiftTab = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(shiftTab)
        assert.equal(shiftTab.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[buttons.length - 1])

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.equal(bar.el.dataset.visible, 'true')
        assert.equal(dom.body.style.paddingBottom, '64px')
    })

    it('returns focus to a cookie link that opened the drawer', async () => {
        const dom = installDom()
        const { bar } = mountPair(dom)
        await settle()

        const link = createEl('a', { href: '/cookie/offcanvas' })
        dom.body.appendChild(link)
        link.focus()
        document.dispatchEvent(clickEvent(link))
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(bar.el.dataset.visible, 'false')

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, link)
    })

    it('returns focus to the control that emitted Manager:Request', async () => {
        const dom = installDom()
        mountPair(dom)
        await settle()

        const opener = createEl('button', { type: 'button' })
        dom.body.appendChild(opener)
        opener.focus()
        window.Shopware.emit('ViewsTheme:Cookie:Manager:Request')
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, opener)
    })
})
