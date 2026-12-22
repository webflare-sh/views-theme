export function installDrawerGlobals(t) {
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

    t.after(() => {
        delete globalThis.Element
        delete globalThis.KeyboardEvent
        delete globalThis.ShopwareComponent
        delete globalThis.document
        delete globalThis.window
        delete globalThis.ResizeObserver
        delete globalThis.matchMedia
        delete globalThis.getComputedStyle
        delete globalThis.cancelAnimationFrame
        delete globalThis.requestAnimationFrame
    })
}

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
    const attr = selector.match(/^([a-z]+)?\[([\w-]+)(?:="([^"]*)")?\]$/)
    if (!attr) {
        return el.tag === selector
    }
    const [, tag, name, value] = attr
    const actual = el.getAttribute(name)
    return (!tag || el.tag === tag) && (value === undefined ? actual !== null : actual === value)
}

function descendants(root) {
    return root.children.flatMap((child) => [child, ...descendants(child)])
}

export function createEl(tag, attrs = {}) {
    const attrMap = new Map(Object.entries(attrs))
    const listeners = new Map()
    const classes = new Set((attrs.class ?? '').split(/\s+/).filter(Boolean))

    const el = Object.assign(new Element(), {
        tag,
        id: attrs.id ?? '',
        value: attrs.value ?? '',
        hidden: attrMap.has('hidden'),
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
            return descendants(el).find((child) => matches(child, selector)) ?? null
        },
        querySelectorAll(selector) {
            return descendants(el).filter((child) => matches(child, selector))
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
            for (let node = el; node; node = node.parent) {
                for (const fn of node._listeners.get(event.type) ?? []) {
                    fn(event)
                }
            }
            document.dispatchEvent(event)
        },
        focus() {
            document.activeElement = el
        },
        _listeners: listeners,
    })

    Object.defineProperty(el, 'isConnected', { get: () => document.body.contains(el) })
    return el
}

function cloneTree(node) {
    const copy = createEl(node.tag, Object.fromEntries(node._attrs))
    for (const child of node.children ?? []) {
        copy.appendChild(cloneTree(child))
    }
    return copy
}

export function clickEvent(target) {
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

export function keyEvent(key, extras = {}) {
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

export function installDom() {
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

    globalThis.document = {
        body,
        activeElement: body,
        documentElement: body,
        createElement(tag) {
            if (tag !== 'template') {
                return createEl(tag)
            }
            const template = createEl('template')
            template.content = {}
            Object.defineProperty(template, 'innerHTML', {
                set(value) {
                    template.content.firstElementChild = parseHtml(value)
                },
            })
            return template
        },
        getElementById(id) {
            return body.querySelector(`#${id}`)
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
        querySelector: body.querySelector,
        querySelectorAll: body.querySelectorAll,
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
                return descendants(root).filter(isFocusable)
            },
        },
    })

    return { body, focused }
}

export function installShopware(components) {
    const listeners = new Map()
    const instances = new Map()

    function register(name, el, instance) {
        const byName = instances.get(el) ?? new Map()
        byName.set(name, instance)
        instances.set(el, byName)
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
            const options = JSON.parse(el.getAttribute('data-component-options') || '{}')
            const instance = new Component(el, options)
            instance.init()
            register(name, el, instance)
            return instance
        },
        getComponentInstanceByElement(name, el) {
            return instances.get(el)?.get(name) ?? null
        },
    }

    return { register }
}

export async function settle() {
    await new Promise((resolve) => setTimeout(resolve, 0))
}
