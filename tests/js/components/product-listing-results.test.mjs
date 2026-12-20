import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

globalThis.ShopwareComponent = class {
    constructor(el, options) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}
const { default: Results } = await import('../../../src/Resources/views/components/Product/Listing/Results.js')
const { default: Box } = await import('../../../src/Resources/views/components/Product/Box.js')

describe('Product listing analytics', () => {
    const owner = { options: { categories: { item_category: 'Home', item_category2: 'Mugs' } } }
    beforeEach(() => {
        globalThis.document = {}
        globalThis.window = { Shopware: { getComponentInstanceByElement: (_, el) => el.instance } }
    })

    function mount(index) {
        const el = { closest: () => ({ instance: owner }) }
        const list = { item_list_name: 'Category', item_list_id: 'category' }
        el.instance = new Results(el, { listing: {
            ...list,
            items: [{ ...list, _productId: 'internal', item_id: 'SKU', index }],
        } })
        el.instance.init()
        return el.instance
    }

    it('reports the initial result and only mounted XHR replacements after grant', (t) => {
        const { events, destroy } = setupAnalytics()
        t.after(destroy)
        const initial = mount(0)
        initial.destroy()
        updateConsent({ analytics: false })
        mount(12).destroy()
        mount(24)
        updateConsent({ analytics: true })
        assert.deepEqual(events.map(({ name, parameters }) => [name, parameters.items[0].index]), [
            ['view_item_list', 0],
            ['view_item_list', 24],
        ])
        assert.equal(events[1].parameters.item_list_name, 'Mugs')
        assert.equal(events[1].parameters.items[0].item_category, 'Home')
    })

    it('selects only product links and keeps the originating list and position', (t) => {
        const { events, destroy } = setupAnalytics()
        t.after(destroy)
        const results = mount(14)
        const listeners = new Map()
        const el = {
            closest: () => results.el,
            contains: () => true,
            addEventListener: (type, listener) => listeners.set(type, listener),
            removeEventListener: (type) => listeners.delete(type),
        }
        const box = new Box(el, { productId: 'internal' })
        box.init()
        const target = { closest: (selector) => selector === 'a[href]' ? {} : null }
        listeners.get('click')({ target: { closest: () => null } })
        listeners.get('auxclick')({ type: 'auxclick', target, button: 2 })
        listeners.get('click')({ target: { closest: () => ({}) } })
        assert.equal(events.length, 1)
        listeners.get('click')({ target })
        listeners.get('auxclick')({ type: 'auxclick', target, button: 1 })
        assert.deepEqual(events.slice(1).map(({ name }) => name), ['select_item', 'select_item'])
        assert.equal(events[1].parameters.item_list_id, 'category:Home/Mugs')
        assert.equal(events[1].parameters.item_list_id, events[0].parameters.items[0].item_list_id)
        assert.equal(events[1].parameters.item_list_name, 'Mugs')
        assert.equal(events[1].parameters.items[0].index, 14)
        assert.equal(events[1].parameters.items[0].item_id, 'SKU')
        assert.ok(!JSON.stringify(events).includes('internal'))
        box.destroy()
        assert.equal(listeners.size, 0)
    })
})
