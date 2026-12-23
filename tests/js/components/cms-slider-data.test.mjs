import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import { test } from 'node:test'
import { setImmediate as flush } from 'node:timers/promises'

class Criteria {
    constructor(page, limit) { Object.assign(this, { page, limit }) }
    setIds(ids) { this.ids = ids }
    setTerm(term) { this.term = term }
    setTotalCountMode(mode) { this.mode = mode }
    addSorting() {}
    addFilter(filter) { this.filter = filter }
    static sort() {}
    static equalsAny(key, values) { return { key, values } }
}

const data = { Classes: { Criteria } }
const location = {}
const hooks = {}
const ref = value => ({ value })
const vue = {
    ref,
    shallowRef: ref,
    computed: get => Object.defineProperty({}, 'value', { get }),
    onMounted: callback => { hooks.mount = callback },
    onBeforeUnmount: callback => { hooks.unmount = callback },
    onScopeDispose: callback => { hooks.dispose = callback },
    watch(source, callback, options) {
        let cleanup
        const run = value => {
            cleanup?.()
            return callback(value, undefined, fn => { cleanup = fn })
        }
        if (options?.immediate) return run(source())
        if (Array.isArray(source)) hooks.media = () => run(source.map(entry => entry.value))
        else hooks.search = value => { source.value = value; run(value) }
    },
}

// The Node suite runs without installing the administration workspace.
globalThis.sliderModules = { data, location, ...vue }
const mocks = {
    vue: 'ref, shallowRef, computed, watch, onMounted, onBeforeUnmount, onScopeDispose',
    '@shopware-ag/meteor-admin-sdk': 'data, location',
}
const loader = registerHooks({
    resolve(name, context, next) {
        if (!Object.hasOwn(mocks, name)) return next(name, context)
        return { shortCircuit: true, url: 'data:text/javascript,export const {' + mocks[name] + '} = globalThis.sliderModules' }
    },
})
const { useEntitySearch } = await import('../../../src/Resources/app/meteor-app/src/cms/slider/useEntitySearch.ts')
const { useSlider } = await import('../../../src/Resources/app/meteor-app/src/cms/slider/useSlider.ts')
loader.deregister()
delete globalThis.sliderModules

function repository(type, selected = null) {
    const calls = []
    data.repository = name => {
        assert.equal(name, type)
        return {
            get: async id => { assert.equal(id, selected.id); return selected },
            search: criteria => new Promise(resolve => calls.push({ criteria, resolve })),
        }
    }
    return calls
}

test('product search debounces, ignores stale responses and keeps selected products through pagination', async t => {
    t.mock.timers.enable({ apis: ['setTimeout'] })
    const calls = repository('product', { id: 'a', translated: { name: 'Saved' }, productNumber: 'SKU' })
    const picker = useEntitySearch('product', () => 'a')
    assert.equal(calls[0].criteria.page, 1)
    assert.equal(calls[0].criteria.limit, 25)
    hooks.search('su')
    hooks.search(' summer ')
    t.mock.timers.tick(299)
    assert.equal(calls.length, 1)
    t.mock.timers.tick(1)
    assert.equal(calls[1].criteria.term, 'summer')
    const product = { id: 'b', name: 'Second' }
    calls[1].resolve(Object.assign([product], { total: 26 }))
    await flush()
    assert.equal(picker.hasMore.value, true)
    const loading = picker.load()
    assert.equal(calls[2].criteria.page, 2)
    assert.equal(calls[2].criteria.limit, 25)
    calls[2].resolve(Object.assign([product, { id: 'c', name: 'Third' }], { total: 26 }))
    await loading
    calls[0].resolve([])
    await flush()
    assert.equal(picker.hasMore.value, false)
    assert.deepEqual(picker.options.value.map(row => row.label), ['Saved · SKU', 'Second', 'Third'])
    hooks.search('other')
    t.mock.timers.tick(300)
    assert.equal(calls[3].criteria.page, 1)
    hooks.search('cancel')
    hooks.dispose()
    t.mock.timers.tick(300)
    assert.equal(calls.length, 4)
})

test('landing page failures can retry the same page and categories exclude folders', async () => {
    const calls = repository('landing_page')
    const picker = useEntitySearch('landing_page', () => null)
    calls[0].resolve(null)
    await flush()
    assert.equal(picker.failed.value, true)
    const retry = picker.load()
    assert.equal(calls[1].criteria.page, 1)
    calls[1].resolve([{ id: 'a', translated: { name: 'Collection' } }])
    await retry
    assert.deepEqual(picker.options.value, [{ value: 'a', label: 'Collection' }])
    hooks.dispose()
    const categories = repository('category')
    useEntitySearch('category', () => null)
    assert.deepEqual(categories[0].criteria.filter, { key: 'type', values: ['page', 'link'] })
    hooks.dispose()
})

test('slot subscription wins over a late initial load and batches only uncached viewport images', async () => {
    globalThis.window = { location: { search: '?elementId=hero' } }
    const dataset = 'views-slider__config-element__hero'
    const calls = repository('media')
    const lifecycle = []
    location.startAutoResizer = () => lifecycle.push('start')
    location.stopAutoResizer = () => lifecycle.push('stop')
    let receive, initial, saved
    data.subscribe = (id, callback) => {
        assert.equal(id, dataset)
        receive = callback
        return () => lifecycle.push('unsubscribe')
    }
    data.get = () => new Promise(resolve => { initial = resolve })
    data.update = payload => { saved = payload }
    const editor = useSlider()
    const mounted = hooks.mount()
    const a = 'a'.repeat(32)
    const b = 'b'.repeat(32)
    const c = 'c'.repeat(32)
    const items = [{ id: a, media: { mobile: a, tablet: b } }, { id: b, media: { desktop: a } }]
    receive({ data: { slot: 'content', config: { items: { source: 'static', value: items } } } })
    initial({})
    await mounted
    const load = hooks.media()
    assert.equal(editor.loadingMedia.value, true)
    assert.deepEqual(calls[0].criteria.ids, [a, b])
    const image = { id: a, url: '/a.jpg', mimeType: 'image/jpeg' }
    calls[0].resolve([image, { ...image, id: b, private: true }])
    await load
    assert.equal(editor.loadingMedia.value, false)
    assert.deepEqual([...editor.images.value], [[a, '/a.jpg'], [b, null]])
    editor.update('autoplay', true)
    assert.equal(saved.id, dataset)
    assert.equal(saved.data.slot, 'content')
    assert.equal(saved.data.config.items.value[1].media.mobile, null)
    saved.data.config.items.value[0].title = 'mutated'
    assert.equal(editor.config.value.items.value[0].title, '')
    editor.update('items', [...items, { media: { desktop: c } }])
    const stale = hooks.media()
    assert.deepEqual(calls[1].criteria.ids, [c])
    editor.update('items', items)
    await hooks.media()
    calls[1].resolve([{ ...image, id: c }])
    await stale
    assert.equal(editor.images.value.has(c), false)
    editor.update('items', [{ media: { tablet: c } }])
    const failed = hooks.media()
    calls[2].resolve(null)
    await failed
    assert.equal(editor.mediaError.value, true)
    editor.retryMedia()
    const retry = hooks.media()
    calls[3].resolve([{ ...image, id: c }])
    await retry
    assert.equal(editor.mediaError.value, false)
    assert.equal(editor.images.value.get(c), image.url)
    hooks.unmount()
    assert.deepEqual(lifecycle, ['start', 'unsubscribe', 'stop'])
})
