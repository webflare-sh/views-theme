import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

describe('Wishlist:MergeHint', () => {
    let WishlistMergeHint
    let busListeners

    function emit(eventName, payload) {
        for (const fn of busListeners.get(eventName) ?? []) {
            fn(payload)
        }
    }

    beforeEach(async () => {
        busListeners = new Map()

        globalThis.ShopwareComponent = class ShopwareComponent {
            constructor(el, options = {}) {
                this.el = el
                this.options = { ...this.constructor.options, ...options }
            }
        }
        globalThis.window = {
            Shopware: {
                on(eventName, fn) {
                    const list = busListeners.get(eventName) ?? []
                    list.push(fn)
                    busListeners.set(eventName, list)
                },
                off(eventName, fn) {
                    const list = busListeners.get(eventName)
                    if (list) {
                        busListeners.set(eventName, list.filter((item) => item !== fn))
                    }
                },
            },
        }

        ;({ default: WishlistMergeHint } = await import(
            '../../../src/Resources/views/components/Wishlist/MergeHint.js'
        ))
    })

    afterEach(() => {
        delete globalThis.ShopwareComponent
        delete globalThis.window
    })

    it('shows the element when the merged event fires', () => {
        const el = { hidden: true }
        const hint = new WishlistMergeHint(el)
        hint.init()

        assert.equal(el.hidden, true)

        emit('ViewsTheme:Wishlist:Merged', { count: 2 })

        assert.equal(el.hidden, false)

        hint.destroy()
    })

    it('hides the element when close() is called', () => {
        const el = { hidden: true }
        const hint = new WishlistMergeHint(el)
        hint.init()

        emit('ViewsTheme:Wishlist:Merged', { count: 1 })
        assert.equal(el.hidden, false)

        hint.close()
        assert.equal(el.hidden, true)

        hint.destroy()
    })

    it('unsubscribes on destroy() so later merged events do not show the element', () => {
        const el = { hidden: true }
        const hint = new WishlistMergeHint(el)
        hint.init()
        hint.destroy()

        assert.deepEqual(busListeners.get('ViewsTheme:Wishlist:Merged'), [])

        emit('ViewsTheme:Wishlist:Merged', { count: 1 })
        assert.equal(el.hidden, true)
    })
})
