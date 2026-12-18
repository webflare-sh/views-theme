import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: Carousel } =
    await import('../../../src/Resources/views/components/Carousel.js')

function mount(t, options = {}) {
    t.mock.timers.enable({ apis: ['setTimeout'] })
    const motion = Object.assign(new EventTarget(), { matches: false })
    const changes = []
    globalThis.document = new EventTarget()
    globalThis.window = Object.assign(new EventTarget(), {
        matchMedia: () => motion,
        Shopware: { emit: (_, { index }) => changes.push(index) },
    })
    let intersect
    globalThis.IntersectionObserver = class {
        constructor(callback) {
            intersect = (visible) => callback([{ isIntersecting: visible }])
        }
        observe() {}
        disconnect() {}
    }
    globalThis.ResizeObserver = class {
        observe() {}
        disconnect() {}
    }
    globalThis.getComputedStyle = () => ({ direction: 'ltr' })
    let frame
    globalThis.requestAnimationFrame = (callback) => {
        frame = callback
        return 1
    }
    globalThis.cancelAnimationFrame = () => {}
    const status = element()
    const root = Object.assign(new EventTarget(), {
        dataset: {},
        matches: () => root.paused,
        querySelector: () => status,
        querySelectorAll: (selector) =>
            selector.includes(':Item')
                ? items
                : selector.includes(':Dot')
                  ? dots
                  : [],
    })
    function element() {
        return Object.assign(new EventTarget(), {
            closest: () => root,
            setAttribute(key, value) {
                this[key] = value
            },
            removeAttribute(key) {
                delete this[key]
            },
            toggleAttribute(key, value) {
                this[key] = value
            },
            getAttribute(key) {
                return this[key]
            },
        })
    }
    const track = Object.assign(element(), {
        tabIndex: 0,
        scrollLeft: 0,
        clientWidth: 100,
        scrollWidth: 300,
        scrollTo({ left }) {
            this.scrollLeft = left
        },
        setPointerCapture() {},
    })
    const items = [0, 1, 2].map((i) =>
        Object.assign(element(), {
            offsetLeft: i * 100,
            offsetWidth: 100,
            parentElement: track,
            'aria-label': String(i + 1),
        }),
    )
    const dots = items.map(element)
    const carousel = new Carousel()
    carousel.el = root
    carousel.options = {
        ...Carousel.options,
        keyboard: true,
        autoplayTimeout: 1000,
        ...options,
    }
    carousel.init()
    t.after(() => carousel.destroy())
    return {
        carousel,
        root,
        track,
        status,
        dots,
        items,
        changes,
        motion,
        intersect,
        tick: () => t.mock.timers.tick(1000),
        finish: () => frame(performance.now() + 1000),
    }
}

test('dots, status and intrinsic sizing follow selection, swipe and silent goTo', (t) => {
    const { carousel, track, status, dots, items, changes } = mount(t, {
        autoHeight: true,
    })
    dots[2].dispatchEvent(new Event('click'))
    assert.equal(track.scrollLeft, 200)
    assert.equal(status.textContent, '3')
    assert.equal(items[2]['data-inactive'], false)
    track.scrollLeft = 100
    track.dispatchEvent(new Event('scrollend'))
    assert.deepEqual(
        dots.map((dot) => dot['aria-current']),
        ['false', 'true', 'false'],
    )
    carousel.goTo(0)
    assert.equal(dots[0]['aria-current'], 'true')
    assert.deepEqual(changes, [2, 1])
})

test('autoplay waits for visibility, wraps and stops on destroy', (t) => {
    const { carousel, track, intersect, tick, status } = mount(t, {
        autoSlide: true,
    })
    tick()
    assert.equal(track.scrollLeft, 0)
    intersect(true)
    assert.equal(status['aria-live'], 'off')
    for (const left of [100, 200, 0]) {
        tick()
        assert.equal(track.scrollLeft, left)
        track.dispatchEvent(new Event('scrollend'))
    }
    intersect(false)
    tick()
    assert.equal(track.scrollLeft, 0)
    intersect(true)
    carousel.destroy()
    tick()
    assert.equal(track.scrollLeft, 0)
})

test('motion preference, hidden document, hover, focus and press pause rotation', async (t) => {
    const { root, track, status, intersect, tick, motion } = mount(t, {
        autoSlide: true,
    })
    intersect(true)
    for (const [target, prop, enter, leave] of [
        [motion, 'matches', 'change', 'change'],
        [document, 'hidden', 'visibilitychange', 'visibilitychange'],
        [root, 'paused', 'mouseenter', 'mouseleave'],
        [root, 'paused', 'focusin', 'focusout'],
    ]) {
        target[prop] = true
        target.dispatchEvent(new Event(enter))
        tick()
        assert.equal(status['aria-live'], 'polite')
        assert.equal(track.scrollLeft, 0)
        target[prop] = false
        target.dispatchEvent(new Event(leave))
        await Promise.resolve()
        assert.equal(status['aria-live'], 'off')
    }
    root.dispatchEvent(new Event('pointerdown'))
    tick()
    assert.equal(track.scrollLeft, 0)
    window.dispatchEvent(new Event('pointerup'))
    tick()
    assert.equal(track.scrollLeft, 100)
})

test('keyboard transitions settle after the configured speed and restore snap', (t) => {
    const { track, finish, carousel } = mount(t, { speed: 500 })
    track.dispatchEvent(
        Object.assign(new Event('keydown'), { key: 'ArrowRight' }),
    )
    assert.equal(track['data-moving'], true)
    finish()
    assert.equal(track['data-moving'], undefined)
    assert.equal(carousel.getIndex(), 1)
    assert.equal(track.scrollLeft, 100)
})

test('mouse drag snaps to the nearest slide and suppresses the link click', (t) => {
    const { track, carousel } = mount(t, { mouseDrag: true })
    function pointer(type, clientX) {
        return Object.assign(new Event(type), {
            pointerId: 1,
            pointerType: 'mouse',
            button: 0,
            buttons: 1,
            clientX,
        })
    }
    track.dispatchEvent(pointer('pointerdown', 80))
    track.dispatchEvent(pointer('pointermove', 10))
    window.dispatchEvent(pointer('pointerup', 10))
    assert.equal(carousel.getIndex(), 1)
    assert.equal(
        track.dispatchEvent(
            Object.assign(new Event('click', { cancelable: true }), {
                detail: 1,
            }),
        ),
        false,
    )
})
