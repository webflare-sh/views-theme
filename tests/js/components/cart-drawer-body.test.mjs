import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../helpers/dom.mjs'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

const cart = { value: 12, items: [{ item_id: 'SKU' }] }

describe('Cart:Drawer:Body', () => {
    let drawer, analytics
    beforeEach(async () => {
        installDom()
        window.Shopware = { on() {}, off() {} }
        globalThis.ShopwareComponent = class {
            el = { closest: () => ({}), querySelector: () => null, replaceChildren() {} }
            options = { ...this.constructor.options, pending: true }
        }
        const { default: Drawer } = await import('../../../src/Resources/views/components/Cart/Drawer/Body.js')
        drawer = new Drawer()
        drawer.init()
    })

    afterEach(() => {
        drawer.destroy()
        analytics.destroy()
        uninstallDom()
    })

    it('tracks the first fetched body and skips empty snapshots', () => {
        analytics = setupAnalytics()
        const next = { childNodes: [], getAttribute: () => JSON.stringify({ analytics: cart }) }
        document.createElement = () => ({
            content: { querySelector: selector => selector.includes('Drawer:Body') ? next : null },
        })
        drawer._drawerEl = { querySelector: () => null }
        assert.deepEqual(analytics.events, [])
        drawer._apply('body')
        assert.equal(drawer._pending, false)
        drawer._view({ items: [] })
        assert.deepEqual(analytics.events, [{ name: 'view_cart', parameters: cart }])
    })

    it('honors trackOffcanvasCart while keeping data for checkout', () => {
        analytics = setupAnalytics({ trackOffcanvasCart: false })
        drawer._view(cart)
        assert.equal(drawer.analytics, cart)
        assert.deepEqual(analytics.events, [])
    })

    it('discards superseded and closed drawer snapshots before consent', () => {
        analytics = setupAnalytics()
        updateConsent({ analytics: false })
        drawer._view(cart)
        drawer._view({ ...cart, value: 18 })
        updateConsent({ analytics: true })
        assert.deepEqual(analytics.events.map(event => event.parameters.value), [18])
        updateConsent({ analytics: false })
        drawer._view(cart)
        drawer.destroy()
        updateConsent({ analytics: true })
        assert.equal(analytics.events.length, 1)
    })
})
