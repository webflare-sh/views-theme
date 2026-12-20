import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { installDom, uninstallDom } from '../helpers/dom.mjs'
import { setupAnalytics } from '../helpers/analytics.mjs'

describe('Cart:Action:Checkout', () => {
    let Checkout, analytics
    beforeEach(async () => {
        installDom()
        analytics = setupAnalytics({ trackOffcanvasCart: false })
        globalThis.ShopwareComponent = class {
            constructor(el) { this.el = el }
        }
        ;({ default: Checkout } = await import('../../../src/Resources/views/components/Cart/Action/Checkout.js'))
    })

    afterEach(() => {
        analytics.destroy()
        uninstallDom()
    })

    for (const component of ['ViewsTheme:Cart:Page', 'ViewsTheme:Cart:Drawer:Body']) {
        it(`tracks the latest ${component} snapshot and releases its listener`, () => {
            const owner = { dataset: { component } }
            const instance = {}
            window.Shopware = {
                getComponentInstanceByElement: (name, el) => name === component && el === owner ? instance : null,
            }
            const link = Object.assign(new EventTarget(), { closest: () => owner })
            const checkout = new Checkout(link)
            checkout.init()
            link.dispatchEvent(new Event('click'))
            instance.analytics = { value: 12, currency: 'EUR', items: [{ item_id: 'SKU', quantity: 1 }] }
            link.dispatchEvent(new Event('click'))
            checkout.destroy()
            link.dispatchEvent(new Event('click'))
            assert.deepEqual(analytics.events, [{ name: 'begin_checkout', parameters: instance.analytics }])
        })
    }
})
