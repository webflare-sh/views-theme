import { afterEach, test } from 'node:test'
import assert from 'node:assert/strict'

globalThis.ShopwareComponent = class {}
const { default: CategoriesOverview } =
    await import('../../../src/Resources/views/components/Cms/CategoriesOverview.js')

afterEach(() => {
    delete globalThis.ResizeObserver
    delete globalThis.getComputedStyle
})

function image(width, height) {
    const attributes = { width, height }
    return {
        objectFit: 'cover',
        writes: [],
        getAttribute: (key) => attributes[key] ?? null,
        get sizes() {
            return this.writes.at(-1) ?? '100vw'
        },
        set sizes(value) {
            this.writes.push(value)
        },
    }
}

function mount(...images) {
    const observers = []
    globalThis.ResizeObserver = class {
        targets = []
        constructor(callback) {
            this.callback = callback
            observers.push(this)
        }
        observe(target) {
            this.targets.push(target)
        }
        disconnect() {
            this.targets = []
        }
        resize(width, height) {
            this.callback(
                this.targets.map((target) => ({
                    target,
                    contentRect: { width, height },
                })),
            )
        }
    }
    globalThis.getComputedStyle = (target) => ({ objectFit: target.objectFit })

    const component = new CategoriesOverview()
    component.el = {
        querySelectorAll(selector) {
            assert.equal(selector, 'img[srcset]')
            return images
        },
    }
    component.init()
    assert.equal(observers.length, 1)
    assert.deepEqual(observers[0].targets, images)

    return { component, observer: observers[0] }
}

test('one observer updates each source width and skips redundant writes', () => {
    const wide = image('2060', '763')
    const portrait = image('600', '1200')
    const { component, observer } = mount(wide, portrait)

    observer.resize(368, 276)
    observer.resize(368, 276)
    observer.resize(283, 212.25)
    observer.resize(152, 114)
    observer.resize(368, 276)
    assert.deepEqual(wide.writes, ['746px', '574px', '308px', '746px'])
    assert.deepEqual(portrait.writes, ['368px', '283px', '152px', '368px'])

    component.destroy()
    assert.deepEqual(observer.targets, [])
})

test('hidden images retain their hints until visible and fit is read again on resize', () => {
    const wide = image('2060', '763')
    const { observer } = mount(wide)
    observer.resize(0, 120)
    observer.resize(160, 0)
    assert.deepEqual(wide.writes, [])

    observer.resize(160, 120)
    assert.equal(wide.sizes, '324px')
    wide.objectFit = 'contain'
    observer.resize(160.25, 120)
    assert.equal(wide.sizes, '161px')
})

test('invalid or missing intrinsic dimensions use the measured width', () => {
    const images = [
        image(),
        image('2060', null),
        image('2060', '0'),
        image('-1', '763'),
        image('2060px', '763'),
        image('2060', '763.5'),
    ]
    const { observer } = mount(...images)
    observer.resize(152.5, 114)
    for (const target of images) {
        assert.equal(target.sizes, '153px')
    }
})

test('without ResizeObserver the server hint survives init and destroy', () => {
    const target = image('2060', '763')
    const component = new CategoriesOverview()
    component.el = { querySelectorAll: () => [target] }
    component.init()
    component.destroy()
    assert.deepEqual(target.writes, [])
})
