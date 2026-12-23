import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: HeaderMain } =
    await import('../../../src/Resources/views/components/Page/Header/Main.js')

function mount({ scrollY = 0, bannerHeight = null } = {}) {
    const events = []
    const listeners = new Map()
    const frames = new Map()
    const win = { scrollY }
    const banner =
        bannerHeight === null
            ? null
            : {
                  height: bannerHeight,
                  getBoundingClientRect: () => ({
                      bottom: banner.height - win.scrollY,
                  }),
              }
    const header = {
        previousElementSibling: banner,
        parentElement: {
            getBoundingClientRect: () => ({ top: -win.scrollY }),
        },
        setAttribute(name, value) {
            this[name] = value
        },
        removeAttribute(name) {
            delete this[name]
        },
    }
    const record = (method) => (name, payload) => {
        assert.equal(name, 'ViewsTheme:Page:Header:StickyChange')
        assert.deepEqual(payload, { el: header, stuck: payload.stuck })
        assert.equal(header['data-stuck'], String(payload.stuck))
        events.push([method, payload.stuck])
    }
    globalThis.window = Object.assign(win, {
        Shopware: { emit: record('emit'), emitQueued: record('emitQueued') },
        addEventListener(name, callback, options) {
            if (name !== 'pageshow') assert.equal(options.passive, true)
            listeners.set(name, callback)
        },
        removeEventListener(name, callback) {
            if (listeners.get(name) === callback) listeners.delete(name)
        },
    })
    let frameId = 0
    globalThis.requestAnimationFrame = (callback) => {
        frames.set(++frameId, callback)
        return frameId
    }
    globalThis.cancelAnimationFrame = (id) => frames.delete(id)
    const flush = () => {
        const pending = [...frames.values()]
        frames.clear()
        pending.forEach((frame) => frame())
    }
    const scrollTo = (y) => {
        win.scrollY = y
        listeners.get('scroll')()
    }

    const main = new HeaderMain()
    main.el = { closest: (selector) => (selector === 'header' ? header : null) }
    main.options = HeaderMain.options
    main.init()
    return { main, header, banner, events, listeners, frames, flush, scrollTo }
}

test('scroll transitions are coalesced per frame and emitted once per change', () => {
    const { main, header, events, listeners, frames, flush, scrollTo } = mount()
    assert.equal(header['data-stuck'], 'false')
    assert.deepEqual(events, [])

    scrollTo(10)
    scrollTo(20)
    assert.equal(frames.size, 1)
    flush()
    scrollTo(400)
    flush()
    scrollTo(0)
    flush()
    assert.deepEqual(events, [
        ['emit', true],
        ['emit', false],
    ])

    scrollTo(50)
    assert.equal(frames.size, 1)
    main.destroy()
    assert.equal(frames.size, 0)
    assert.equal(listeners.size, 0)
    assert.equal(header['data-stuck'], undefined)
})

test('content above the header shifts the threshold, also when measured while stuck', () => {
    const { main, events, flush, scrollTo, banner, listeners } = mount({
        scrollY: 300,
        bannerHeight: 40,
    })
    assert.deepEqual(events, [['emitQueued', true]])

    scrollTo(40)
    flush()
    assert.deepEqual(events.at(-1), ['emit', false])
    scrollTo(41)
    flush()
    assert.deepEqual(events.at(-1), ['emit', true])

    banner.height = 100
    listeners.get('resize')()
    assert.deepEqual(events.at(-1), ['emit', false])
    main.destroy()
})

test('pageshow rechecks a restored scroll position', () => {
    const { main, header, events, listeners } = mount()
    window.scrollY = 500
    listeners.get('pageshow')()
    listeners.get('pageshow')()
    assert.equal(header['data-stuck'], 'true')
    assert.deepEqual(events, [['emit', true]])
    main.destroy()
})
