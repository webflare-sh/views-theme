import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { attach, detach } from '@views-theme/modules/listing/store.js'

function createAnchor({ disabled = false } = {}) {
    const attrs = new Map()
    if (disabled) {
        attrs.set('aria-disabled', 'true')
    }
    const listeners = new Map()

    return {
        getAttribute(name) {
            return attrs.has(name) ? attrs.get(name) : null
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
    }
}

describe('Pagination:Item', () => {
    let PaginationItem
    let executor
    let applied
    let reviewCalls
    let panelElement

    beforeEach(async () => {
        applied = []
        reviewCalls = []
        panelElement = null

        executor = {
            apply(patch, options) {
                applied.push({ patch, options })
            },
            reset() {},
            resetFilters() {},
            syncControls() {},
        }

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.document = {
            querySelector(selector) {
                return selector === '[data-component="ViewsTheme:Review:Panel"]' ? panelElement : null
            },
        }
        globalThis.window = {
            Shopware: {
                callMethod(component, method, ...args) {
                    reviewCalls.push({ component, method, args })
                },
            },
        }

        const mod = await import('../../../src/Resources/views/components/Pagination/Item.js')
        PaginationItem = mod.default
    })

    afterEach(() => {
        detach(executor)
        delete globalThis.ShopwareComponent
        delete globalThis.document
        delete globalThis.window
    })

    it('lets plain links navigate natively when listingComponent is null', () => {
        attach(executor)
        const el = createAnchor()
        const item = new PaginationItem(el, {
            page: 2,
            listingComponent: null,
            listingSelector: null,
        })
        item.init()

        const { defaultPrevented } = el.click()

        assert.equal(defaultPrevented, false)
        assert.deepEqual(applied, [])
        assert.deepEqual(reviewCalls, [])

        item.destroy()
    })

    it('still prevents navigation on disabled links when listingComponent is null', () => {
        const el = createAnchor({ disabled: true })
        const item = new PaginationItem(el, {
            page: 1,
            listingComponent: null,
            listingSelector: null,
        })
        item.init()

        const { defaultPrevented } = el.click()

        assert.equal(defaultPrevented, true)
        assert.deepEqual(applied, [])

        item.destroy()
    })

    it('prevents default and delegates to the listing store for Product:Listing', () => {
        attach(executor)
        const el = createAnchor()
        const item = new PaginationItem(el, {
            page: 2,
            listingComponent: 'ViewsTheme:Product:Listing',
            listingSelector: '[data-component="ViewsTheme:Product:Listing"]',
        })
        item.init()

        const { defaultPrevented } = el.click()

        assert.equal(defaultPrevented, true)
        assert.deepEqual(applied, [{ patch: { p: 2 }, options: { resetPage: false } }])

        item.destroy()
    })

    it('delegates to Review:Panel only when the panel is present in the DOM', () => {
        const el = createAnchor()
        const item = new PaginationItem(el, {
            page: 3,
            listingComponent: 'ViewsTheme:Review:Panel',
            listingSelector: '[data-component="ViewsTheme:Review:Panel"]',
        })
        item.init()

        const withoutPanel = el.click()
        assert.equal(withoutPanel.defaultPrevented, false)
        assert.deepEqual(reviewCalls, [])

        panelElement = {}
        const withPanel = el.click()
        assert.equal(withPanel.defaultPrevented, true)
        assert.deepEqual(reviewCalls, [
            {
                component: 'ViewsTheme:Review:Panel',
                method: 'apply',
                args: [{ p: 3 }, { resetPage: false }],
            },
        ])

        item.destroy()
    })
})
