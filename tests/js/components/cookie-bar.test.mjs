import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

const cookieDir = new URL('../../../src/Resources/views/components/Cookie/', import.meta.url)

it('centers the card between its inline insets and caps its width at 660px by default', () => {
    const css = readFileSync(new URL('Bar.css', cookieDir), 'utf8')
    const cva = readFileSync(new URL('Bar.cva.twig', cookieDir), 'utf8')

    assert.match(css, /inset-inline:\s*var\(--vi-cookie-bar-inset, 12px\)/)
    assert.match(cva, /root:\s*\{\s*base:\s*'[^']*\bmx-auto\b/)
    assert.doesNotMatch(css, /margin-inline\s*:/)
    assert.match(css, /max-width:\s*var\(--vi-cookie-bar-max-w, 660px\)/)
    assert.doesNotMatch(css, /translateX\(/i)
})

it('hides bottom-end controls when they would overlap the visible centered card', () => {
    const theme = readFileSync(new URL('../../../app/storefront/src/scss/_theme.scss', cookieDir), 'utf8')
    const rules = theme.match(/body:has\(\.vi-cookie-bar\[data-visible='true'\]\)\s*\{(.*?)^\}/ms)

    assert.ok(rules)
    assert.match(rules[1], /@media \(max-width: 799\.98px\)\s*\{\s*\.vi-scroll-up\s*\{\s*display: none;/)
    assert.match(rules[1], /@media \(max-width: 1531\.98px\)\s*\{\s*\.vi-wishlist-merge-hint\s*\{\s*display: none;/)
})

it('keeps Configure, Necessary only and optional Accept all in reading order below the privacy text', () => {
    const template = readFileSync(new URL('Bar.html.twig', cookieDir), 'utf8')
    const cva = readFileSync(new URL('Bar.cva.twig', cookieDir), 'utf8')
    const blocks = Object.fromEntries(
        [...template.matchAll(/{% block (\w+) %}(.*?){% endblock %}/gs)].map(([, name, body]) => [name, body]),
    )

    assert.deepEqual(Object.keys(blocks), ['text', 'configure', 'deny', 'accept'])
    assert.match(template, /{% if acceptAll %}\s*{% block accept %}/)
    assert.match(blocks.configure, /<twig:ViewsTheme:Cookie:Manager:Action\b/)
    assert.match(blocks.configure, /color: 'outline-light'/)
    assert.match(blocks.configure, /size: 'sm'/)
    assert.match(blocks.deny, /label: 'cookie\.deny'\|trans\b/)
    for (const name of ['deny', 'accept']) {
        assert.match(blocks[name], /<twig:ViewsTheme:Button\b/)
        assert.match(blocks[name], /size: 'sm'/)
        assert.match(blocks[name], /color: 'primary'/)
        assert.match(blocks[name], /name: 'action'/)
        assert.ok(blocks[name].includes(`value: '${name}'`))
    }
    assert.match(cva, /inner: [^}]*\bflex-column\b/)
    assert.match(cva, /actions: [^}]*\bflex-wrap\b/)
    assert.doesNotMatch(template + cva, /ViewsTheme:Close|pill:\s*true|rounded-pill|\border-/)
})

it('gives the outline-light Configure button at least 3:1 focus contrast on white by default', () => {
    const theme = readFileSync(new URL('../../../app/storefront/src/scss/_theme.scss', cookieDir), 'utf8')
    const { fields } = JSON.parse(readFileSync(new URL('../../../theme.json', cookieDir), 'utf8')).config
    assert.match(theme, /\.btn-outline-light\s*\{[^}]*--btn-focus-shadow-rgb:\s*var\(--body-color-rgb\);/)

    // Bootstrap blends the focus shadow at 50% opacity over the white card.
    const [r, g, b] = fields['body-color'].value.match(/[\da-f]{2}/gi).map(hex => {
        const channel = Math.round((parseInt(hex, 16) + 255) / 2) / 255
        return ((channel + 0.055) / 1.055) ** 2.4
    })
    const luminance = 0.2126 * r + 0.7152 * g + 0.0722 * b
    const contrast = 1.05 / (luminance + 0.05)
    assert.ok(contrast >= 3, 'Focus contrast was ' + contrast + ':1')
})

it('labels cookie.deny as necessary cookies only in both storefront languages', () => {
    const labels = { 'de-DE': 'Nur notwendige', 'en-GB': 'Necessary only' }
    for (const [locale, label] of Object.entries(labels)) {
        const file = new URL(`../../../snippet/${locale}/storefront.${locale}.json`, cookieDir)
        assert.equal(JSON.parse(readFileSync(file, 'utf8')).cookie.deny, label, locale)
    }
})

function createEl() {
    const listeners = new Map()

    return {
        dataset: {},
        offsetHeight: 48,
        bottom: '12px',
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

    globalThis.getComputedStyle = (el) => ({ bottom: el.bottom })
    globalThis.ResizeObserver = class {
        constructor(callback) {
            this.callback = callback
        }
        observe(el) {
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
        delete globalThis.getComputedStyle
    })

    it('reserves the card height and resolved bottom once across repeated shows and resizes', () => {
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

        el.offsetHeight = 120
        el.resize()
        assert.equal(style.paddingBottom, '132px')
        el.bottom = '36.5px'
        window.dispatchEvent(new Event('resize'))
        assert.equal(style.paddingBottom, '156.5px')

        document.dispatchEvent({ type: 'hideCookieBar' })
        assert.equal(style.paddingBottom, 'var(--footer-gap)')
        style.paddingBottom = '8px'
        el.resize()
        bar.hide()
        assert.equal(style.paddingBottom, '8px')

        bar.show()
        assert.equal(style.paddingBottom, '156.5px')
        bar.destroy()
        window.dispatchEvent(new Event('resize'))
        assert.equal(style.paddingBottom, '8px')
    })

    it('falls back to the card height for an unresolved bottom and clears temporary padding', () => {
        installDom()
        const el = createEl()
        el.bottom = 'auto'
        const bar = new CookieBar(el)

        bar.init()
        assert.equal(document.body.style.paddingBottom, '48px')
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
