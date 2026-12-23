import { test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: Carousel } =
    await import('../../../src/Resources/views/components/Carousel.js')

function mount(t, { withDots = true, ...options } = {}, total = 3) {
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
        constructor(callback) {
            this.callback = callback
        }
        observe(target) {
            target.resize = this.callback
        }
        disconnect() {}
    }
    globalThis.getComputedStyle = () => ({
        direction: 'ltr',
        getPropertyValue: () => track.slides || '',
        columnGap: '12px',
    })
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
        querySelectorAll(selector) {
            if (selector.includes(':Item')) return items
            if (selector.includes(':Dot')) return dots
            if (selector.includes(':Autoplay')) return [nested, autoplay]
            return []
        },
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
        scrollWidth: total * 100,
        scrollTo({ left }) {
            this.scrollLeft = left
        },
        setPointerCapture() {},
    })
    const items = Array.from({ length: total }, (_, i) =>
        Object.assign(element(), {
            offsetLeft: i * 100,
            offsetWidth: 100,
            parentElement: track,
            'aria-label': String(i + 1),
        }),
    )
    const dots = withDots ? items.map(element) : []
    const nested = Object.assign(element(), { closest: () => ({}) })
    const autoplay = Object.assign(element(), {
        hidden: true,
        'data-component-options': JSON.stringify({
            pauseLabel: 'Pause slideshow',
            playLabel: 'Play slideshow',
        }),
    })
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
        autoplay,
        nested,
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

test('autoplay works without dots and keeps the icon and action label in sync', (t) => {
    const { autoplay, track, intersect, tick } = mount(t, {
        autoSlide: true,
        withDots: false,
    })
    intersect(true)
    assert.equal(autoplay.hidden, false)
    assert.equal(autoplay['data-paused'], false)
    assert.equal(autoplay['aria-label'], 'Pause slideshow')

    autoplay.dispatchEvent(new Event('click'))
    tick()
    assert.equal(track.scrollLeft, 0)
    assert.equal(autoplay['data-paused'], true)
    assert.equal(autoplay['aria-label'], 'Play slideshow')

    autoplay.dispatchEvent(new Event('click'))
    tick()
    assert.equal(track.scrollLeft, 100)
    assert.equal(autoplay['data-paused'], false)
    assert.equal(autoplay['aria-label'], 'Pause slideshow')
})

test('autoplay stays hidden when only one item is discovered', (t) => {
    const { autoplay } = mount(t, { autoSlide: true, withDots: false }, 1)
    assert.equal(autoplay.hidden, true)
})

test('pause survives temporary suspensions and play waits for focus to leave', async (t) => {
    const { root, track, status, autoplay, nested, intersect, tick, motion } =
        mount(t, { autoSlide: true })
    intersect(true)
    nested.dispatchEvent(new Event('click'))
    assert.equal(status['aria-live'], 'off')
    assert.equal(autoplay['aria-label'], 'Pause slideshow')
    assert.equal(autoplay.hidden, false)
    autoplay.dispatchEvent(new Event('click'))
    assert.equal(autoplay['data-paused'], true)
    assert.equal(autoplay['aria-label'], 'Play slideshow')
    assert.equal(autoplay.title, 'Play slideshow')
    assert.equal(status['aria-live'], 'polite')

    intersect(false)
    intersect(true)
    motion.matches = true
    motion.dispatchEvent(new Event('change'))
    assert.equal(autoplay.hidden, true)
    assert.equal(autoplay.disabled, true)
    motion.matches = false
    motion.dispatchEvent(new Event('change'))
    assert.equal(autoplay.disabled, false)
    assert.equal(autoplay.hidden, false)
    root.dispatchEvent(new Event('mouseleave'))
    root.dispatchEvent(new Event('pointerdown'))
    window.dispatchEvent(new Event('pointerup'))
    document.hidden = true
    document.dispatchEvent(new Event('visibilitychange'))
    document.hidden = false
    document.dispatchEvent(new Event('visibilitychange'))
    tick()
    assert.equal(track.scrollLeft, 0)

    root.paused = true
    root.dispatchEvent(new Event('focusin'))
    autoplay.dispatchEvent(new Event('click'))
    assert.equal(autoplay['data-paused'], false)
    assert.equal(autoplay.title, 'Pause slideshow')
    tick()
    assert.equal(status['aria-live'], 'polite')
    assert.equal(track.scrollLeft, 0)
    root.paused = false
    root.dispatchEvent(new Event('focusout'))
    await Promise.resolve()
    autoplay.dispatchEvent(new Event('click'))
    autoplay.dispatchEvent(new Event('click'))
    tick()
    assert.equal(status['aria-live'], 'off')
    assert.equal(track.scrollLeft, 100)
})

test('autoplay pauses on loss of overflow without restarting on each scroll', (t) => {
    const { track, status, autoplay, tick, intersect } = mount(t, {
        autoSlide: true,
    })
    intersect(true)
    track.scrollWidth = track.clientWidth
    track.resize()
    tick()
    assert.equal(autoplay.hidden, true)
    assert.equal(status['aria-live'], 'polite')
    track.scrollWidth = 300
    track.resize()
    assert.equal(autoplay.hidden, false)
    t.mock.timers.tick(500)
    track.dispatchEvent(new Event('scrollend'))
    t.mock.timers.tick(500)
    assert.equal(track.scrollLeft, 100)
})

test('pause settles an animated transition and teardown removes the listener', (t) => {
    const { carousel, track, autoplay, intersect, tick } = mount(t, {
        autoSlide: true,
        speed: 500,
    })
    intersect(true)
    tick()
    assert.equal(track['data-moving'], true)
    autoplay.dispatchEvent(new Event('click'))
    assert.equal(track['data-moving'], undefined)
    assert.equal(track.scrollLeft, 0)
    autoplay.dispatchEvent(new Event('click'))
    carousel.destroy()
    track.scrollLeft = 100
    autoplay.dispatchEvent(new Event('click'))
    assert.equal(track.scrollLeft, 100)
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

test('the last dot stays selected when two items share the final page', (t) => {
    const { track, dots, changes } = mount(t)
    track.clientWidth = 200
    dots[2].dispatchEvent(new Event('click'))
    assert.equal(track.scrollLeft, 100)
    track.dispatchEvent(new Event('scrollend'))
    assert.equal(dots[2]['aria-current'], 'true')
    assert.deepEqual(changes, [2])
})

test('fixed pages include the separating gap and re-pin on item resize', (t) => {
    const { carousel, items, track, dots, tick } = mount(t, {}, 5)
    track.clientWidth = 212
    track.scrollWidth = 548
    track.slides = '2'
    items.forEach((item, index) => (item.offsetLeft = index * 112))
    carousel.next()
    assert.equal(track.scrollLeft, 224)
    track.dispatchEvent(new Event('scrollend'))
    assert.equal(dots[2]['aria-current'], 'true')
    carousel.prev()
    assert.equal(track.scrollLeft, 0)
    carousel.goTo(1)
    track.slides = '3'
    track.scrollWidth = 361
    items.forEach((item, index) => {
        item.offsetLeft = Math.round((index * 224) / 3)
        item.offsetWidth = 63
    })
    items[0].resize()
    tick()
    assert.equal(track.scrollLeft, 75)
    assert.equal(dots[1]['aria-current'], 'true')
})
