import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'

const cookieDir = new URL('../../../src/Resources/views/components/Cookie/', import.meta.url)

it('centers the focusable card in a fixed wrapper that lets clicks through around it', () => {
    const css = readFileSync(new URL('Bar.css', cookieDir), 'utf8')
    const cva = readFileSync(new URL('Bar.cva.twig', cookieDir), 'utf8')
    const template = readFileSync(new URL('Bar.html.twig', cookieDir), 'utf8')

    assert.match(cva, /root: [^}]*position-fixed bottom-0 start-0 end-0 px-3 px-sm-4 pe-none/)
    assert.match(cva, /inner: [^}]*mx-auto mb-3 mb-sm-4 pe-auto/)
    assert.match(template, /attributes\.defaults\(\{[^}]*hidden: true/)
    assert.match(template, /<section\s+{{ vi_attrs\('inner'\)\.defaults\(\{\s*role: 'region',\s*tabindex: '-1',\s*'aria-label': label/)
    assert.match(css, /padding-bottom:\s*env\(safe-area-inset-bottom, 0px\)/)
    assert.match(css, /max-width:\s*var\(--vi-cookie-bar-max-w, 660px\)/)
})

it('stacks search and fullscreen above the bar and wishlist hint and below drawers and modals', () => {
    const layer = (file) => {
        const css = readFileSync(new URL('../' + file + '.css', cookieDir), 'utf8')
        return Number(css.match(/z-index:\s*var\(--[\w-]+,\s*(\d+)\)/)[1])
    }
    const bar = layer('Cookie/Bar')
    const search = layer('Search/Overlay')
    const fullscreen = layer('Gallery/Fullscreen')

    assert.ok(layer('Scroll/Up') < bar)
    assert.ok(bar + 1 < search)
    assert.ok(search < fullscreen)
    assert.ok(fullscreen < Math.min(layer('Drawer'), layer('Modal')))
})

it('keeps Configure, Necessary only and optional Accept all in reading order below the privacy text', () => {
    const template = readFileSync(new URL('Bar.html.twig', cookieDir), 'utf8')
    const cva = readFileSync(new URL('Bar.cva.twig', cookieDir), 'utf8')
    const blocks = Object.fromEntries(
        [...template.matchAll(/{% block (\w+) %}(.*?){% endblock %}/gs)].map(([, name, body]) => [name, body]),
    )

    assert.deepEqual(Object.keys(blocks), ['text', 'configure', 'deny', 'accept'])
    assert.ok(blocks.text.includes("'viewsTheme.cookie.messageTextPage'|trans({ '%url%': privacyUrl })|raw"))
    assert.match(template, /{% if acceptAll %}\s*{% block accept %}/)
    assert.match(blocks.configure, /<twig:ViewsTheme:Cookie:Manager:Action\b/)
    assert.match(blocks.configure, /color: 'outline-light'/)
    assert.match(blocks.configure, /size: 'sm'/)
    assert.match(blocks.deny, /label: 'cookie\.deny'\|trans\b/)
    assert.match(blocks.deny, /color: 'outline-light'/)
    assert.match(blocks.accept, /color: 'success'/)
    for (const name of ['deny', 'accept']) {
        assert.match(blocks[name], /<twig:ViewsTheme:Button\b/)
        assert.match(blocks[name], /size: 'sm'/)
        assert.match(blocks[name], /name: 'action'/)
        assert.ok(blocks[name].includes(`value: '${name}'`))
    }
    assert.match(cva, /inner: [^}]*\bflex-column\b/)
    assert.match(cva, /actions: [^}]*\bflex-wrap\b/)
    assert.doesNotMatch(template + cva, /ViewsTheme:Close|pill:\s*true|rounded-pill|\border-/)
})

it('uses white text for Accept all and keeps outline-light focus contrast at least 3:1 on white', () => {
    const theme = readFileSync(new URL('../../../app/storefront/src/scss/_theme.scss', cookieDir), 'utf8')
    const { fields } = JSON.parse(readFileSync(new URL('../../../theme.json', cookieDir), 'utf8')).config
    assert.match(theme, /\.btn-success\s*\{[^}]*--btn-color:\s*var\(--white\);/)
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

it('localises the banner message, privacy link and necessary-only label in both storefront languages', () => {
    const expected = {
        'de-DE': {
            deny: 'Nur notwendige',
            message: 'Wir verwenden technisch notwendige Cookies, damit Shop, Warenkorb und Ihr Kundenkonto zuverlässig funktionieren. Optionale Cookies helfen bei Analyse und Personalisierung – Sie können sie akzeptieren, ablehnen oder verwalten. Mehr dazu in unserer <a href="%url%">Datenschutzerklärung</a>.',
        },
        'en-GB': {
            deny: 'Necessary only',
            message: 'We use essential cookies so the shop, cart, and your customer account work reliably. Optional cookies help with analytics and personalisation — you can accept, reject, or manage them. Learn more in our <a href="%url%">privacy policy</a>.',
        },
    }
    for (const [locale, { deny, message }] of Object.entries(expected)) {
        const file = new URL(`../../../snippet/${locale}/storefront.${locale}.json`, cookieDir)
        const snippets = JSON.parse(readFileSync(file, 'utf8'))
        assert.equal(snippets.cookie.deny, deny, locale)
        assert.equal(snippets.viewsTheme.cookie.messageTextPage, message, locale)
    }
})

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
