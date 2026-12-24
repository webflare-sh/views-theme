import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import { test } from 'node:test'
import { setImmediate as flush } from 'node:timers/promises'

class Criteria {
    constructor(page, limit) { Object.assign(this, { page, limit }) }
    setIds(ids) { this.ids = ids }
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
    watch(source, callback, options) {
        let cleanup
        const run = value => {
            cleanup?.()
            return callback(value, undefined, fn => { cleanup = fn })
        }
        if (Array.isArray(source)) hooks.media = () => run(source.map(entry => entry.value))
        else hooks.select = value => { source.value = value; return run(value) }
        if (options?.immediate) run(source.value)
    },
}

// The Node suite runs without installing the administration workspace.
globalThis.sliderModules = { data, location, ...vue }
const mocks = {
    vue: 'ref, shallowRef, computed, watch, onMounted, onBeforeUnmount',
    '@shopware-ag/meteor-admin-sdk': 'data, location',
}
const loader = registerHooks({
    resolve(name, context, next) {
        if (!Object.hasOwn(mocks, name)) return next(name, context)
        return { shortCircuit: true, url: 'data:text/javascript,export const {' + mocks[name] + '} = globalThis.sliderModules' }
    },
})
const { useTargetAvailability } = await import('../../../src/Resources/app/meteor-app/src/cms/slider/useTargetAvailability.ts')
const { useSlider } = await import('../../../src/Resources/app/meteor-app/src/cms/slider/useSlider.ts')
loader.deregister()
delete globalThis.sliderModules

function repository(type) {
    const calls = []
    data.repository = name => {
        assert.equal(name, type)
        return {
            get: id => new Promise((resolve, reject) => calls.push({ id, resolve, reject })),
            search: criteria => new Promise(resolve => calls.push({ criteria, resolve })),
        }
    }
    return calls
}

test('a missing saved product warns without clearing its ID, and clearing removes the warning', async () => {
    const calls = repository('product')
    const targetId = ref('a')
    const { unavailable } = useTargetAvailability('product', targetId)
    assert.equal(calls[0].id, 'a')
    calls[0].resolve(null)
    await flush()
    assert.equal(unavailable.value, true)
    assert.equal(targetId.value, 'a')
    await hooks.select(null)
    assert.equal(unavailable.value, false)
    assert.equal(calls.length, 1)
})

test('a failed landing page lookup warns only for the current selection', async () => {
    const calls = repository('landing_page')
    const { unavailable } = useTargetAvailability('landing_page', ref(null))
    assert.equal(calls.length, 0)
    const first = hooks.select('a')
    const second = hooks.select('b')
    calls[1].resolve({ id: 'b' })
    await second
    calls[0].reject(new Error('Unavailable'))
    await first
    assert.equal(unavailable.value, false)
    const third = hooks.select('c')
    calls[2].reject(new Error('Unavailable'))
    await third
    assert.equal(unavailable.value, true)
})

test('category folders warn until a page or link is selected', async () => {
    const calls = repository('category')
    const { unavailable } = useTargetAvailability('category', ref(null))
    for (const type of ['folder', 'page', 'folder', 'link']) {
        const check = hooks.select(type)
        calls.at(-1).resolve({ id: type, type })
        await check
        assert.equal(unavailable.value, type === 'folder')
    }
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
