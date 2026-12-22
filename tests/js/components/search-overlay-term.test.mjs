import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'
import { setupAnalytics } from '../helpers/analytics.mjs'
import { updateConsent } from '@views-theme/modules/analytics/ga4.js'

globalThis.ShopwareComponent = class ShopwareComponent {
    constructor(el, options = {}) {
        this.el = el
        this.options = { ...this.constructor.options, ...options }
    }
}

const { default: SearchAction } = await import(
    '../../../src/Resources/views/components/Search/Action.js'
)
const { default: SearchBar } = await import(
    '../../../src/Resources/views/components/Search/Bar.js'
)

function actionEl() {
    return {
        addEventListener() {},
        removeEventListener() {},
        setAttribute() {},
        removeAttribute() {},
        focus() {},
    }
}

function installLocation(url) {
    globalThis.document = {
        querySelector() {
            return null
        },
    }
    globalThis.window = {
        location: new URL(url),
        Shopware: {
            on() {},
            off() {},
        },
    }
}

describe('Search:Action term restoration', () => {
    beforeEach(() => {
        installLocation('https://shop.test/')
    })

    it('seeds the search term from the search page URL only', () => {
        installLocation('https://shop.test/search?search=shoes')
        const onSearch = new SearchAction(actionEl(), { searchPagePath: '/search' })
        onSearch.init()
        assert.equal(onSearch._preservedTerm, 'shoes')

        installLocation('https://shop.test/search/?search=shoes')
        const trailingSlash = new SearchAction(actionEl(), { searchPagePath: '/search/' })
        trailingSlash.init()
        assert.equal(trailingSlash._preservedTerm, 'shoes')

        installLocation('https://shop.test/Clothing?search=shoes')
        const elsewhere = new SearchAction(actionEl(), { searchPagePath: '/search' })
        elsewhere.init()
        assert.equal(elsewhere._preservedTerm, null)

        installLocation('https://shop.test/search')
        const empty = new SearchAction(actionEl(), { searchPagePath: '/search' })
        empty.init()
        assert.equal(empty._preservedTerm, '')
    })

    it('keeps a cleared term on the next open', async () => {
        installLocation('https://shop.test/search?search=shoes')
        const action = new SearchAction(actionEl(), { searchPagePath: '/search' })
        action.init()

        const opened = []
        action._mountAndOpenOverlay = async () => {
            opened.push(action._preservedTerm)
        }

        await action.open()
        action._onOverlayClose({ term: '' })
        await action.open()

        assert.deepEqual(opened, ['shoes', ''])
    })
})

describe('Search:Bar suggest and clear', () => {
    beforeEach(() => {
        globalThis.window = { location: new URL('https://shop.test/') }
        globalThis.document = {
            dispatchEvent() {},
        }
    })

    function barWithInput(value = '') {
        const listeners = new Map()
        const input = {
            value,
            addEventListener(type, fn) {
                const list = listeners.get(type) ?? []
                list.push(fn)
                listeners.set(type, list)
            },
            removeEventListener() {},
            setAttribute() {},
            removeAttribute() {},
            getAttribute() {
                return null
            },
            dispatch(type) {
                for (const fn of listeners.get(type) ?? []) {
                    fn({ type, target: input })
                }
            },
        }
        const attributes = new Map()
        const form = {
            querySelector() {
                return input
            },
            addEventListener() {},
            removeEventListener() {},
            setAttribute(name, value) {
                attributes.set(name, value)
            },
            removeAttribute(name) {
                attributes.delete(name)
            },
        }
        const bar = new SearchBar(form, {
            suggestUrl: '/vi/search/suggest',
            minChars: 3,
            delay: 250,
        })
        bar.init()

        return { bar, input, attributes }
    }

    function pendingSuggestions(t) {
        const requests = []
        t.mock.method(globalThis, 'fetch', (_, { signal }) => {
            const { promise, resolve, reject } = Promise.withResolvers()
            requests.push({ signal, resolve, reject })
            return promise
        })
        return requests
    }

    it('clears aria-busy immediately when the field is cleared during a request', async (t) => {
        const { bar, input, attributes } = barWithInput('shoes')
        const requests = pendingSuggestions(t)
        const pending = bar._fetchSuggest(input.value)
        assert.equal(attributes.get('aria-busy'), 'true')

        input.value = ''
        input.dispatch('input')
        assert.equal(requests[0].signal.aborted, true)
        assert.equal(attributes.has('aria-busy'), false)

        requests[0].reject(requests[0].signal.reason)
        await pending
        assert.equal(attributes.has('aria-busy'), false)
    })

    it('keeps aria-busy until the newer suggestion request settles', async (t) => {
        const { bar, input, attributes } = barWithInput('shoes')
        const requests = pendingSuggestions(t)
        bar._mountResults = () => {}
        const first = bar._fetchSuggest(input.value)
        input.value = 'shirts'
        const second = bar._fetchSuggest(input.value)

        assert.equal(requests[0].signal.aborted, true)
        requests[0].reject(requests[0].signal.reason)
        await first
        assert.equal(attributes.get('aria-busy'), 'true')

        requests[1].resolve(new Response('<div></div>'))
        await second
        assert.equal(attributes.has('aria-busy'), false)
    })

    it('deduplicates suggest, view-all and submit, tracking the displayed term on view-all', async (t) => {
        const { events, destroy } = setupAnalytics()
        t.after(destroy)
        const { bar, input } = barWithInput('shoes')
        bar._mountResults = () => { bar._resultsEl = { contains: () => true } }
        globalThis.fetch = async () => ({ ok: true, text: async () => '<div></div>' })
        await bar._fetchSuggest('shoes')
        bar._onSubmit({})
        input.value = 'shirts'
        const link = { closest: () => true }
        bar._onResultsClick({ target: { closest: () => link } })
        assert.deepEqual(events, [{ name: 'search', parameters: { search_term: 'shoes' } }])
        bar._onSubmit({})
        assert.equal(events[1].parameters.search_term, 'shirts')
        bar._onResultsClick({ target: { closest: () => link } })
        assert.equal(events[2].parameters.search_term, 'shoes')

        updateConsent({ analytics: false })
        const pending = bar._fetchSuggest('shirts')
        updateConsent({ analytics: true })
        await pending
        assert.equal(events.length, 3)
    })

    it('runs suggest immediately when a restored term is long enough', async () => {
        const { bar, input } = barWithInput()
        const mounted = []
        bar._mountResults = (html) => {
            mounted.push(html)
            bar._resultsEl = {
                id: 'suggest',
                remove() {},
            }
        }
        let fetched
        globalThis.fetch = () => {
            fetched = Promise.resolve({
                ok: true,
                status: 200,
                text: async () => '<div id="suggest"></div>',
            })

            return fetched
        }

        bar.onOpened('shoes')
        await fetched
        await new Promise((resolve) => {
            setTimeout(resolve, 0)
        })

        assert.equal(input.value, 'shoes')
        assert.deepEqual(mounted, ['<div id="suggest"></div>'])
    })

    it('clears suggest immediately when the native search clear empties the field', () => {
        const { bar, input } = barWithInput('shoes')
        let removed = false
        bar._resultsEl = {
            remove() {
                removed = true
            },
        }

        input.value = ''
        input.dispatch('search')

        assert.equal(removed, true)
        assert.equal(bar._resultsEl, null)
    })
})
