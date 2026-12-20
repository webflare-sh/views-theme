import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../../helpers/dom.mjs'
import { configure, consentToken, isEnabled, registerView, track, updateConsent } from '@views-theme/modules/analytics/ga4.js'
import { UPDATE_EVENT } from '@views-theme/modules/cookie/consent.js'

const analytics = 'google-analytics-enabled'
const ads = 'google-ads-enabled'
const cart = { currency: 'EUR', value: 4, items: [{ item_id: 'SKU', quantity: 2, price: 2 }] }
const purchase = { ...cart, transaction_id: 'ORDER' }
const emailHash = 'a'.repeat(64)

function storage() {
    const values = new Map()
    return {
        setItem: (key, value) => values.set(key, value),
        getItem: key => values.get(key) ?? null,
        removeItem: key => values.delete(key),
    }
}

describe('ViewsTheme analytics', () => {
    let events, jar, scripts, dispose, channel
    let sequence = 0

    function start(options = {}) {
        dispose = configure({ active: true, trackingId: channel, trackOrders: true, ...options })
    }

    function cookies(detail) {
        document.dispatchEvent(new CustomEvent(UPDATE_EVENT, { detail }))
    }

    function commands(name) {
        return window.dataLayer.filter(entry => entry[0] === name).map(entry => [...entry])
    }

    beforeEach(() => {
        ;({ jar } = installDom())
        channel = 'G-TEST' + sequence++
        events = []
        scripts = []
        window.localStorage = storage()
        window.sessionStorage = storage()
        window.salesChannelId = 'shop'
        document.createElement = () => ({})
        document.head = { append: script => scripts.push(script) }
        const target = new EventTarget()
        document.addEventListener = target.addEventListener.bind(target)
        document.removeEventListener = target.removeEventListener.bind(target)
        document.dispatchEvent = target.dispatchEvent.bind(target)
        document.addEventListener('ViewsTheme:Analytics:Event', event => events.push(event.detail))
    })

    afterEach(() => {
        dispose?.()
        uninstallDom()
    })

    it('does nothing for disabled, blank and invalid tracking settings', () => {
        jar.set(analytics, '1')
        for (const options of [{ active: false }, { trackingId: '  ' }, { trackingId: 'unknown' }]) {
            start(options)
            updateConsent({ analytics: true })
            assert.equal(isEnabled(), false)
            assert.equal(window.dataLayer, undefined)
            dispose()
        }
    })

    it('fails closed under external consent and releases only current mounted views on grant', async () => {
        window.useDefaultCookieConsent = false
        jar.set(analytics, 'true')
        globalThis.ShopwareComponent = class {}
        const { default: Analytics } = await import('../../../../src/Resources/views/components/Analytics.js')
        const head = new Analytics()
        head.el = { textContent: JSON.stringify({ active: true, trackingId: ' ' + channel + ' ', anonymizeIp: false }) }
        const old = registerView('view_item', cart)
        const element = { isConnected: true }
        registerView('view_item_list', cart, { element })
        const current = registerView('view_cart', cart)
        head.init()
        dispose = () => head.destroy()
        current.update({ ...cart, value: 5 })
        old()
        element.isConnected = false
        track('add_to_cart', cart)
        head.updateConsent({ ads: true })
        assert.equal(consentToken(), null)
        assert.equal(scripts.length, 0)
        assert.deepEqual(commands('consent')[0], ['consent', 'default', {
            analytics_storage: 'denied', ad_storage: 'denied', ad_user_data: 'denied', ad_personalization: 'denied',
        }])
        head.updateConsent({ analytics: true })
        assert.deepEqual(events, [{ name: 'view_cart', parameters: { ...cart, value: 5 } }])
        assert.equal(scripts[0].src, 'https://www.googletagmanager.com/gtag/js?id=' + channel)
        assert.equal(commands('config')[0][2].anonymize_ip, false)
        assert.deepEqual(commands('event'), [['event', 'view_cart', { ...cart, value: 5 }]])
        assert.deepEqual(window.dataLayer.slice(0, 5).map(message => message[0]), ['consent', 'consent', 'consent', 'js', 'config'])
        assert.equal(window.gtagActive, undefined)
        head.destroy()
        cookies({ [analytics]: true })
        assert.equal(isEnabled(), false)
    })

    it('handles partial changes, clears identifiers on revocation and loads the tag once', () => {
        window.location.search = '?gclid=click-1'
        jar.set(analytics, '1')
        jar.set('_swag_ga_1', 'x')
        jar.set('_gat_gtag_1', 'x')
        jar.set('unrelated', '1')
        start({ anonymizeIp: true, views: [{ name: 'view_item', parameters: cart }] })
        const first = consentToken()
        const gclid = () => window.localStorage.getItem('google-analytics-shop-gclid')
        assert.equal(commands('config')[0][2].anonymize_ip, true)
        assert.equal(commands('config')[0][2].page_location.includes('gclid'), false)
        assert.equal(gclid(), null)
        cookies({ [ads]: true })
        assert.equal(gclid(), 'click-1')
        assert.equal(commands('consent').at(-1)[2].ad_user_data, 'granted')
        cookies({ unrelated: true })
        cookies({ [ads]: false })
        assert.equal(gclid(), null)
        assert.equal(consentToken(), first)
        assert.equal(commands('consent').at(-1)[2].analytics_storage, 'granted')
        cookies({ [ads]: true })
        window.location.search = ''
        cookies({ [analytics]: false })
        track('login', { method: 'mail' })
        assert.equal(isEnabled(), false)
        assert.equal(window['ga-disable-' + channel], true)
        assert.equal(gclid(), null)
        assert.equal(jar.has('_swag_ga_1'), false)
        assert.equal(jar.has('_gat_gtag_1'), false)
        assert.equal(jar.has('unrelated'), true)
        assert.deepEqual(commands('set').at(-1), ['set', 'user_data', null])
        cookies({ [analytics]: true })
        assert.notEqual(consentToken(), first)
        assert.equal(window['ga-disable-' + channel], false)
        assert.equal(events.length, 1)
        assert.equal(scripts.length, 1)
    })

    it('honors explicit denial of a previous page grant before loading the tag', () => {
        jar.set('_swag_ga_1', 'x')
        window.localStorage.setItem('google-analytics-shop-gclid', 'click')
        start()
        updateConsent({ analytics: false, ads: false })
        assert.equal(window.localStorage.getItem('google-analytics-shop-gclid'), null)
        assert.equal(jar.has('_swag_ga_1'), false)
        assert.equal(scripts.length, 0)
    })

    it('restores a consented click ID on the next page without changing the address', () => {
        jar.set(analytics, '1')
        jar.set(ads, '1')
        window.location.search = '?gclid=click-2'
        start()
        dispose()
        window.location.search = '?p=2'
        start()
        assert.equal(commands('config').at(-1)[2].page_location, 'https://shop.test/?p=2&gclid=click-2')
        assert.equal(window.location.search, '?p=2')
    })

    it('requires explicit ads permission for Enhanced Conversions and isolates public events', () => {
        jar.set(analytics, '1')
        start({ enhancedConversions: true })
        track('purchase', purchase, { emailHash })
        assert.deepEqual(commands('set'), [])
        updateConsent({ ads: true })
        const data = {
            transaction_id: 'NEXT', user_data: { emailHash }, emailHash, source: document, _methodId: 'private',
            items: [{ item_id: 'SKU', _id: 'line', _productId: 'product', sha256_email_address: emailHash },
                { item_id: 'internal', _productId: 'internal', item_name: 'Tea' }],
        }
        track('purchase', data, { emailHash })
        track('purchase', data, { emailHash })
        assert.deepEqual(commands('set'), [
            ['set', 'user_data', { sha256_email_address: emailHash }], ['set', 'user_data', null],
        ])
        assert.equal(events.length, 2)
        assert.deepEqual(events[1], { name: 'purchase', parameters: {
            transaction_id: 'NEXT', items: [{ item_id: 'SKU' }, { item_name: 'Tea' }],
        } })
        events[1].parameters.items[0].item_id = 'changed'
        assert.equal(commands('event').at(-1)[2].items[0].item_id, 'SKU')
        dispose()
        start({ enhancedConversions: true })
        track('purchase', purchase, { emailHash })
        assert.equal(events.length, 2)
    })

    it('checks order, enhanced conversion and offcanvas flags separately', () => {
        jar.set(analytics, '1')
        jar.set(ads, '1')
        start({ trackOrders: false, enhancedConversions: true, trackOffcanvasCart: false })
        track('purchase', purchase, { emailHash })
        registerView('view_cart', cart, { drawer: true })
        registerView('view_cart', cart)
        dispose()
        start({ enhancedConversions: false, trackOffcanvasCart: true })
        registerView('view_cart', cart, { drawer: true })
        track('purchase', purchase, { emailHash })
        assert.deepEqual(commands('set'), [])
        assert.deepEqual(events.map(event => event.name), ['view_cart', 'view_cart', 'purchase'])
    })

    it('clears GTM ecommerce before each commerce event and sends flat search parameters', () => {
        start({ trackingId: 'GTM-TEST' })
        updateConsent({ analytics: true })
        assert.equal(scripts[0].src, 'https://www.googletagmanager.com/gtm.js?id=GTM-TEST')
        track('add_to_cart', cart)
        track('search', { search_term: '  tea ' })
        track('search', { search_term: 'tea' })
        track('search', { search_term: 'x@invalid' })
        assert.deepEqual(window.dataLayer.slice(-3), [
            { ecommerce: null }, { event: 'add_to_cart', ecommerce: cart }, { event: 'search', search_term: 'tea' },
        ])
        assert.deepEqual(commands('event'), [])
        assert.equal(events.length, 2)
    })

    it('deduplicates checkout methods across pages and resets at both checkout boundaries', () => {
        const shipping = { ...cart, shipping_tier: 'Standard', _methodId: 'first' }
        const payment = { ...cart, payment_type: 'Invoice' }
        jar.set(analytics, '1')
        start({ views: [{ name: 'add_shipping_info', parameters: shipping, onSubmit: true }] })
        assert.deepEqual(events, [])
        track('add_shipping_info')
        dispose()
        start()
        for (const boundary of ['begin_checkout', 'purchase']) {
            track('add_shipping_info', shipping)
            track('add_payment_info', payment)
            track('add_payment_info', payment)
            track('add_shipping_info', { ...shipping, _methodId: 'second' })
            track(boundary, boundary === 'purchase' ? purchase : cart)
        }
        track('add_payment_info', payment)
        assert.deepEqual(events.map(({ name }) => name), [
            'add_shipping_info', 'add_payment_info', 'add_shipping_info', 'begin_checkout',
            'add_shipping_info', 'add_payment_info', 'add_shipping_info', 'purchase', 'add_payment_info',
        ])
    })

    it('carries missing categories from the product to confirmed adds and forgets them after purchase', () => {
        jar.set(analytics, '1')
        start()
        track('view_item', { items: [{ item_id: 'SKU', item_category: 'Home', item_category2: 'Mugs' }] })
        track('add_to_cart', cart)
        dispose()
        start()
        track('view_cart', { items: [{ item_id: 'SKU', item_category: 'Kitchen' }] })
        track('purchase', purchase)
        track('view_cart', cart)
        assert.deepEqual(events.map(event => event.parameters.items[0].item_category), [
            'Home', 'Home', 'Kitchen', 'Home', undefined,
        ])
        assert.equal(events[3].parameters.items[0].item_category2, 'Mugs')
    })

    it('keeps page-local deduplication when storage writes are blocked', () => {
        window.localStorage.setItem = window.sessionStorage.setItem = () => { throw new Error('blocked') }
        jar.set(analytics, '1')
        start()
        for (let i = 0; i < 2; i++) track('purchase', purchase)
        for (let i = 0; i < 2; i++) track('add_payment_info', { ...cart, payment_type: 'Invoice' })
        assert.deepEqual(events.map(({ name }) => name), ['purchase', 'add_payment_info'])
    })

    it('uses the cookie update contract for a mid-session purchase and clears GTM user data', () => {
        window.useDefaultCookieConsent = true
        start({
            trackingId: 'GTM-EC', enhancedConversions: true,
            views: [{ name: 'purchase', parameters: purchase, emailHash }],
        })
        cookies({ [analytics]: false, [ads]: true })
        assert.deepEqual(events, [])
        cookies({ [analytics]: true })
        assert.deepEqual(events, [{ name: 'purchase', parameters: purchase }])
        assert.deepEqual(window.dataLayer.slice(-4).map(entry => entry[0] ? [...entry] : entry), [
            ['set', 'user_data', { sha256_email_address: emailHash }],
            { ecommerce: null }, { event: 'purchase', ecommerce: purchase },
            ['set', 'user_data', null],
        ])
        cookies({ [analytics]: false, [ads]: false })
        cookies({ [analytics]: true, [ads]: true })
        assert.equal(events.length, 1)
    })

    it('consumes selection attribution once on the matching variant and clears it on revocation', () => {
        jar.set(analytics, '1')
        start()
        const list = { item_list_id: 'category', item_list_name: 'Tea', index: 24 }
        const selection = { items: [{ item_id: 'P', _productId: 'parent', ...list }] }
        const variant = { items: [{ item_id: 'V', _parentId: 'parent' }] }
        track('select_item', selection)
        dispose()
        start()
        track('view_item', variant)
        track('view_item', variant)
        track('select_item', selection)
        updateConsent({ analytics: false })
        updateConsent({ analytics: true })
        track('view_item', variant)
        assert.deepEqual(events[1].parameters.items, [{ item_id: 'V', ...list }])
        assert.deepEqual(events[2].parameters.items, [{ item_id: 'V' }])
        assert.deepEqual(events[4].parameters.items, [{ item_id: 'V' }])
    })
})
