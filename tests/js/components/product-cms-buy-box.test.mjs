import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setBodyLock } from '@views-theme/modules/body-lock.js'
import { apply, detach, getSnapshot } from '@views-theme/modules/configurator/store.js'

globalThis.ShopwareComponent = class ShopwareComponent {
    constructor(el, options = {}) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
        this.init()
    }
}

function createEl({ id = '', component = null } = {}) {
    const attrs = new Map()
    if (component) {
        attrs.set('data-component', component)
    }
    const listeners = new Map()

    return {
        id,
        isConnected: true,
        children: [],
        scrolled: null,
        focused: false,
        getAttribute(name) {
            return attrs.has(name) ? attrs.get(name) : null
        },
        setAttribute(name, value) {
            attrs.set(name, String(value))
        },
        addEventListener(type, fn) {
            listeners.set(type, [...(listeners.get(type) ?? []), fn])
        },
        removeEventListener(type, fn) {
            listeners.set(type, (listeners.get(type) ?? []).filter((item) => item !== fn))
        },
        click() {
            let defaultPrevented = false
            const event = {
                type: 'click',
                preventDefault() {
                    defaultPrevented = true
                },
            }
            for (const fn of listeners.get('click') ?? []) {
                fn(event)
            }
            return { defaultPrevented }
        },
        closest() {
            return this.owner ?? null
        },
        querySelectorAll() {
            return []
        },
        replaceChildren(...nodes) {
            this.children = nodes
        },
        scrollIntoView(options) {
            this.scrolled = options
        },
        focus() {
            this.focused = true
        },
    }
}

function installShopware({ instances = new Map() } = {}) {
    const bus = new Map()
    const mounted = []

    globalThis.window = {
        location: new URL('https://shop.test/landing'),
        Shopware: {
            on(name, fn) {
                bus.set(name, [...(bus.get(name) ?? []), fn])
            },
            off(name, fn) {
                bus.set(name, (bus.get(name) ?? []).filter((item) => item !== fn))
            },
            emit(name, payload) {
                for (const fn of bus.get(name) ?? []) {
                    fn(payload)
                }
            },
            getComponentInstanceByElement(name, el) {
                return instances.get(el)?.name === name ? instances.get(el).instance : null
            },
            async getComponent(name) {
                return class {
                    static componentName = name
                }
            },
            initializeComponentOnElement(name, component, el) {
                mounted.push({ name, el })
            },
        },
    }

    return { bus, mounted }
}

describe('Product:Rating:Link', () => {
    let RatingLink
    let elements

    beforeEach(async () => {
        elements = new Map()
        globalThis.document = {
            getElementById(id) {
                return elements.get(id) ?? null
            },
        }
        RatingLink = (await import('../../../src/Resources/views/components/Product/Rating/Link.js')).default
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
    })

    it('opens the reviews tab through the owning Tabs and scrolls to it', () => {
        const tabs = createEl({ component: 'ViewsTheme:Tabs' })
        const tab = createEl({ id: 'review-tab-1', component: 'ViewsTheme:Tabs:Tab' })
        tab.owner = tabs
        elements.set(tab.id, tab)
        const selected = []
        installShopware({
            instances: new Map([[tabs, { name: 'ViewsTheme:Tabs', instance: { select: (id) => selected.push(id) } }]]),
        })

        const link = createEl({ component: 'ViewsTheme:Product:Rating:Link' })
        new RatingLink(link, { target: 'review-tab-1' })

        assert.equal(link.click().defaultPrevented, true)
        assert.deepEqual(selected, ['review-tab-1'])
        assert.deepEqual(tab.scrolled, { behavior: 'smooth', block: 'start' })
    })

    it('opens an accordion item when the reviews live in an accordion', () => {
        const accordion = createEl({ component: 'ViewsTheme:Accordion' })
        const header = createEl({ id: 'review-tab-1', component: 'ViewsTheme:Accordion:Header' })
        header.owner = accordion
        elements.set(header.id, header)
        const opened = []
        installShopware({
            instances: new Map([[accordion, { name: 'ViewsTheme:Accordion', instance: { open: (id) => opened.push(id) } }]]),
        })

        const link = createEl()
        new RatingLink(link, { target: 'review-tab-1' })

        assert.equal(link.click().defaultPrevented, true)
        assert.deepEqual(opened, ['review-tab-1'])
    })

    it('keeps the native anchor when the page has no reviews tab', () => {
        installShopware()
        const link = createEl()
        new RatingLink(link, { target: 'review-tab-1' })

        assert.equal(link.click().defaultPrevented, false)
    })
})

describe('Cms:BuyBox', () => {
    let CmsBuyBox
    let parsed
    let focusTarget

    beforeEach(async () => {
        parsed = createEl({ component: 'ViewsTheme:Product:BuyContainer' })
        focusTarget = createEl({ id: 'group-option' })
        globalThis.document = {
            createElement() {
                return {
                    set innerHTML(html) {
                        this.content = { firstElementChild: html ? parsed : null }
                    },
                }
            },
            getElementById(id) {
                return id === focusTarget.id ? focusTarget : null
            },
        }
        CmsBuyBox = (await import('../../../src/Resources/views/components/Cms/BuyBox.js')).default
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
    })

    it('replaces its content, remounts it and restores focus for its own element id', async () => {
        const { mounted } = installShopware()
        const el = createEl({ component: 'ViewsTheme:Cms:BuyBox' })
        new CmsBuyBox(el, { elementId: 'element-a' })

        window.Shopware.emit('ViewsTheme:Cms:BuyBox:Replace', { elementId: 'element-a', html: '<div></div>', focusId: 'group-option' })
        await new Promise((resolve) => setTimeout(resolve, 0))

        assert.deepEqual(el.children, [parsed])
        assert.deepEqual(mounted.map(({ name }) => name), ['ViewsTheme:Product:BuyContainer'])
        assert.equal(focusTarget.focused, true)
    })

    it('ignores replacements for another buy box', () => {
        installShopware()
        const el = createEl()
        new CmsBuyBox(el, { elementId: 'element-a' })

        window.Shopware.emit('ViewsTheme:Cms:BuyBox:Replace', { elementId: 'element-b', html: '<div></div>' })

        assert.deepEqual(el.children, [])
    })
})

describe('Product:Configurator', () => {
    let Configurator
    let requests

    beforeEach(async () => {
        requests = []
        globalThis.document = {
            querySelector(selector) {
                assert.fail(`Unexpected document query: ${selector}`)
            },
            importNode(source, deep) {
                assert.equal(deep, true)
                return { ...source, remove() { document.body.loader = null } }
            },
            body: {
                appendChild(node) {
                    this.loader = node
                },
                classList: {
                    toggle(name, locked) {
                        assert.equal(name, 'overflow-hidden')
                        this.locked = locked
                    },
                },
            },
        }
        globalThis.fetch = async (url, options) => {
            requests.push({ url: String(url), headers: options.headers })
            return { ok: true, status: 200, text: async () => '<div>variant</div>' }
        }
        Configurator = (await import('../../../src/Resources/views/components/Product/Configurator.js')).default
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
    })

    function createForm() {
        const el = createEl()
        el.querySelector = (selector) => {
            assert.equal(selector, ':scope > template')
            return { content: { firstElementChild: { role: 'status' } } }
        }
        return el
    }

    for (const elementId of [null, 'cms']) {
        it(`aborts a pending ${elementId || 'page'} switch and ignores late responses`, async () => {
            installShopware()
            const events = []
            window.Shopware.emit = (...args) => events.push(args)
            window.location.replace = (url) => events.push(url)
            const response = Promise.withResolvers()
            let signal
            globalThis.fetch = (_, options) => {
                signal = options.signal
                return response.promise
            }
            const configurator = new Configurator(createForm(), {
                configuratorId: 'pending', switchUrl: '/switch', elementId,
            })
            apply('pending', { groupId: 'size', optionId: 'large' })
            assert.equal(document.body.loader.role, 'status')
            assert.equal(document.body.classList.locked, true)
            configurator.destroy()
            assert.equal(signal.aborted, true)
            assert.equal(document.body.loader, null)
            assert.equal(document.body.classList.locked, false)
            response.resolve(Response.json({ url: '/late' }))
            await new Promise((resolve) => setTimeout(resolve, 0))
            assert.deepEqual(events, [])
        })
    }

    it('releases only its own body lock when the page switch fails', async () => {
        installShopware()
        const owner = Symbol('drawer')
        setBodyLock('overflow-hidden', owner, true)
        const configurator = new Configurator(createForm(), {
            configuratorId: 'failed',
            switchUrl: '/switch',
        })
        globalThis.fetch = async () => new Response(null, { status: 500 })
        apply('failed', { groupId: 'size', optionId: 'large' })
        await new Promise((resolve) => setTimeout(resolve, 0))

        assert.equal(document.body.loader, null)
        assert.equal(getSnapshot('failed').busy, false)
        assert.equal(document.body.classList.locked, true)
        setBodyLock('overflow-hidden', owner, false)
        assert.equal(document.body.classList.locked, false)
        configurator.destroy()
    })

    it('loads the buy box of the variant and hands it to the CMS buy box instead of navigating', async () => {
        installShopware()
        const replaced = []
        window.Shopware.on('ViewsTheme:Cms:BuyBox:Replace', (payload) => replaced.push(payload))
        let navigated = false
        window.location.replace = () => {
            navigated = true
        }

        const el = createForm()
        const configurator = new Configurator(el, {
            configuratorId: 'element-a',
            switchUrl: '/widgets/cms/buybox/parent/switch',
            selected: { color: 'red' },
            elementId: 'element-a',
        })

        apply('element-a', { groupId: 'color', optionId: 'blue', focusId: 'color-blue' })
        await new Promise((resolve) => setTimeout(resolve, 0))

        const url = new URL(requests[0].url)
        assert.equal(url.pathname, '/widgets/cms/buybox/parent/switch')
        assert.equal(url.searchParams.get('elementId'), 'element-a')
        assert.equal(url.searchParams.get('switched'), 'color')
        assert.deepEqual(JSON.parse(url.searchParams.get('options')), { color: 'blue' })
        assert.deepEqual(replaced, [{ elementId: 'element-a', html: '<div>variant</div>', focusId: 'color-blue' }])
        assert.equal(navigated, false)
        assert.equal(getSnapshot('element-a').busy, false)

        assert.equal(document.body.loader, null)
        assert.equal(document.body.classList.locked, false)
        detach('element-a', configurator)
    })
})
