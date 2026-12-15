import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

function createEl() {
    const listeners = new Map()

    return {
        dataset: {},
        offsetHeight: 48,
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
        querySelector() {
            return null
        },
    }
}

function installDom({ href = 'https://shop.test/', cookie = '' } = {}) {
    const listeners = new Map()
    const focused = []

    globalThis.ResizeObserver = class {
        observe() {}
        disconnect() {}
    }

    globalThis.fetch = async () => ({
        ok: true,
        json: async () => ({ hash: 'same', languageId: 'lang', elements: [] }),
    })

    globalThis.document = {
        cookie,
        body: { style: {} },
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

    globalThis.window = {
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
    }

    return { focused }
}

describe('CookieBar focus', () => {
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

    it('shows the bar on a fresh visit without taking focus', async () => {
        const { focused } = installDom()
        const el = createEl()
        const bar = new CookieBar(el, {
            groupsUrl: '/cookie/groups',
            privacyUrl: 'https://shop.test/privacy',
        })

        bar.init()
        await new Promise((resolve) => setTimeout(resolve, 0))

        assert.equal(el.dataset.visible, 'true')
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
        assert.equal(focused.length, 0)

        document.dispatchEvent({ type: 'showCookieBar' })

        assert.equal(el.dataset.visible, 'true')
        assert.equal(focused.length, 1)
        assert.equal(focused[0].el, el)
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

        assert.equal(el.dataset.visible, 'true')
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

        assert.equal(el.dataset.visible, 'true')
        assert.equal(focused.length, 0)
        bar.destroy()
    })
})
