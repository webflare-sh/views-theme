import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createEl() {
    const listeners = new Map()

    return {
        hidden: true,
        region: {},
        height: 60,
        getBoundingClientRect() {
            return { height: this.height }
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
        setAttribute() {},
        removeAttribute() {},
        getAttribute() {
            return null
        },
        querySelector(selector) {
            return selector === '[role="region"]' ? this.region : null
        },
    }
}

function installDom({ href = 'https://shop.test/', cookie = '' } = {}) {
    const listeners = new Map()
    const focused = []

    globalThis.ResizeObserver = class {
        constructor(callback) {
            this.callback = callback
        }
        observe(el, options) {
            assert.equal(options.box, 'border-box')
            this.el = el
            el.resize = this.callback
        }
        disconnect() {
            delete this.el.resize
        }
    }

    globalThis.fetch = async () => ({
        ok: true,
        json: async () => ({ hash: 'same', languageId: 'lang', elements: [] }),
    })

    globalThis.document = {
        cookie,
        body: { style: { paddingBottom: '' } },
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
            for (const fn of listeners.get(event.type) ?? []) {
                fn(event)
            }
        },
    }

    globalThis.window = Object.assign(new EventTarget(), {
        location: new URL(href),
        Shopware: {
            on() {},
            off() {},
        },
        focusHandler: {
            setFocus(el, options) {
                focused.push({ el, options })
            },
        },
    })

    return { focused }
}

describe('CookieBar', () => {
    let CookieBar

    beforeEach(async () => {
        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }

        const mod = await import('../../../src/Resources/views/components/Cookie/Bar.js')
        CookieBar = mod.default
    })

    afterEach(() => {
        delete globalThis.document
        delete globalThis.window
        delete globalThis.fetch
        delete globalThis.ShopwareComponent
        delete globalThis.ResizeObserver
    })

    it('reserves the full wrapper height once across repeated shows and resizes', () => {
        installDom()
        const el = createEl()
        const bar = new CookieBar(el)
        const { style } = document.body
        style.paddingBottom = 'var(--footer-gap)'

        bar.init()
        assert.equal(style.paddingBottom, '60px')
        bar.show()
        document.dispatchEvent({ type: 'showCookieBar' })
        assert.equal(style.paddingBottom, '60px')

        el.height = 132
        el.resize()
        assert.equal(style.paddingBottom, '132px')
        el.height = 156.5
        el.resize()
        assert.equal(style.paddingBottom, '156.5px')

        document.dispatchEvent({ type: 'hideCookieBar' })
        assert.equal(el.hidden, true)
        assert.equal(style.paddingBottom, 'var(--footer-gap)')
        style.paddingBottom = '8px'
        el.resize()
        bar.hide()
        assert.equal(style.paddingBottom, '8px')

        bar.show()
        assert.equal(style.paddingBottom, '156.5px')
        bar.destroy()
        assert.equal(el.resize, undefined)
        assert.equal(style.paddingBottom, '8px')
    })

    it('clears temporary padding when the body had no inline padding', () => {
        installDom()
        const el = createEl()
        const bar = new CookieBar(el)

        bar.init()
        assert.equal(document.body.style.paddingBottom, '60px')
        bar.hide()
        assert.equal(document.body.style.paddingBottom, '')
        bar.destroy()
    })

    it('does not reapply padding if a language check finishes after destroy', async () => {
        installDom({ cookie: 'cookie-preference=1; cookie-config-hash={"other":"same"}' })
        document.body.style.paddingBottom = '9px'
        const bar = new CookieBar(createEl(), { groupsUrl: '/cookie/groups' })

        bar.init()
        bar.destroy()
        await new Promise((resolve) => setTimeout(resolve, 0))

        assert.equal(document.body.style.paddingBottom, '9px')
    })

    it('shows the bar on a fresh visit without taking focus', async () => {
        const { focused } = installDom()
        const el = createEl()
        const bar = new CookieBar(el, {
            groupsUrl: '/cookie/groups',
            privacyUrl: 'https://shop.test/privacy',
        })

        bar.init()
        await new Promise((resolve) => setTimeout(resolve, 0))

        assert.equal(el.hidden, false)
        assert.equal(focused.length, 0)
        bar.destroy()
    })

    it('moves focus when showCookieBar opens the bar', async () => {
        const { focused } = installDom({
            cookie: 'cookie-preference=1; cookie-config-hash={"lang":"same"}',
        })
        const el = createEl()
        const bar = new CookieBar(el, {
            groupsUrl: '/cookie/groups',
            privacyUrl: 'https://shop.test/privacy',
        })

        bar.init()
        await new Promise((resolve) => setTimeout(resolve, 0))
        assert.equal(el.hidden, true)
        assert.equal(focused.length, 0)

        document.dispatchEvent({ type: 'showCookieBar' })

        assert.equal(el.hidden, false)
        assert.equal(focused.length, 1)
        assert.equal(focused[0].el, el.region)
        assert.deepEqual(focused[0].options, { preventScroll: true })
        bar.destroy()
    })

    it('does not take focus on the privacy page', () => {
        const { focused } = installDom({ href: 'https://shop.test/privacy' })
        const el = createEl()
        const bar = new CookieBar(el, {
            groupsUrl: '/cookie/groups',
            privacyUrl: 'https://shop.test/privacy',
        })

        bar.init()
        document.dispatchEvent({ type: 'showCookieBar' })

        assert.equal(el.hidden, false)
        assert.equal(focused.length, 0)
        bar.destroy()
    })

    it('does not take focus when show() runs without the event', async () => {
        const { focused } = installDom({
            cookie: 'cookie-preference=1; cookie-config-hash={"lang":"same"}',
        })
        const el = createEl()
        const bar = new CookieBar(el, { groupsUrl: '/cookie/groups' })

        bar.init()
        await new Promise((resolve) => setTimeout(resolve, 0))
        bar.show()

        assert.equal(el.hidden, false)
        assert.equal(focused.length, 0)
        bar.destroy()
    })
})
