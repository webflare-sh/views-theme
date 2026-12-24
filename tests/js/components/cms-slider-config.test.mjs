import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
    addItem,
    getDatasetId,
    getDefaultConfig,
    getEffectiveMedia,
    getInheritedMaxHeight,
    getInheritedRatio,
    isRenderableSlide,
    moveItem,
    normalizeConfig,
    removeItem,
    toPlainClone,
    updateMaxHeight,
    VIEWPORTS,
} from '../../../src/Resources/app/meteor-app/src/cms/slider/types.ts'

const field = value => ({ source: 'static', value })
const empty = { width: null, height: null }
const height = (pixels = null, auto = false) => ({ pixels, auto })
const a = 'a'.repeat(32)
const b = 'b'.repeat(32)
const c = 'c'.repeat(32)

test('slider starts with one blank slide, separate ratios and autoplay disabled', () => {
    const config = getDefaultConfig()
    assert.deepEqual(config.autoplay, field(false))
    assert.deepEqual(config.autoplayInterval, field(5000))
    assert.deepEqual(config.aspectRatio, field({ mobile: empty, tablet: empty, desktop: empty }))
    assert.deepEqual(config.maxHeight, field({ mobile: height(), tablet: height(), desktop: height() }))
    assert.notEqual(config.aspectRatio.value.mobile, config.aspectRatio.value.tablet)
    const [item] = config.items.value
    assert.match(item.id, /^[0-9a-f]{32}$/)
    assert.deepEqual(config.items, field([{
        id: item.id, title: '', description: '', headingTag: 'h2', alignment: 'start',
        media: { mobile: null, tablet: null, desktop: null }, backgroundColor: '',
        linkType: 'none', url: '', categoryId: null, productId: null, landingPageId: null,
        linkStyle: 'full', buttonLabel: '', newTab: false,
    }]))
    assert.deepEqual(normalizeConfig(toPlainClone(config)), config)
})

test('horizontal alignment follows each slide and defaults to start for legacy and invalid settings', () => {
    const config = normalizeConfig({ items: field([
        { alignment: 'center' }, { alignment: 'end' }, { alignment: 'start' }, {}, { alignment: 'bottom' },
    ]) })
    config.items.value = moveItem(config.items.value, 1, -1)
    const items = normalizeConfig(toPlainClone(config)).items.value
    assert.deepEqual(items.map(item => item.alignment), ['end', 'center', 'start', 'start', 'start'])
})

test('slide colors survive reordering and can be reset independently', () => {
    const config = normalizeConfig({ items: field([
        { title: 'Light', backgroundColor: '#fEf', media: { mobile: a } },
        { title: 'Dark', backgroundColor: '#163044' },
        { title: 'Legacy' },
    ]) })
    config.items.value = moveItem(config.items.value, 0, 1)
    const items = normalizeConfig(toPlainClone(config)).items.value
    assert.deepEqual(items.map(item => item.backgroundColor), ['#163044', '#fEf', ''])
    items[1].backgroundColor = ''
    assert.deepEqual(normalizeConfig({ items: field(items) }).items.value.map(item => item.backgroundColor), ['#163044', '', ''])
})

test('slide descriptions retain rich text and existing plain text across save and reload', () => {
    const descriptions = ['<p>New <strong>offers</strong></p><ul><li>Books &amp; gifts</li></ul>', 'Books & gifts']
    const config = normalizeConfig({ items: field(descriptions.map(description => ({ description }))) })
    const saved = normalizeConfig(toPlainClone(config))
    assert.deepEqual(saved.items.value.map(item => item.description), descriptions)
})

test('slider keeps incomplete dimensions editable and inherits only complete smaller ratios', () => {
    const mobile = { width: 7, height: 12 }
    const tablet = { width: 4, height: 3 }
    const ratios = normalizeConfig({ aspectRatio: field({
        mobile, tablet: { width: 4, height: -1 }, desktop: { width: '2', height: 1.5 },
    }) }).aspectRatio.value
    assert.deepEqual(ratios, { mobile, tablet: { width: 4, height: null }, desktop: empty })
    assert.deepEqual(getInheritedRatio(ratios, 'mobile').value, { width: 16, height: 9 })
    assert.deepEqual(getInheritedRatio(ratios, 'desktop'), { source: 'mobile', value: mobile })
    assert.deepEqual(getInheritedRatio({ ...ratios, tablet }, 'desktop'), { source: 'tablet', value: tablet })
    assert.deepEqual(getInheritedRatio({ ...ratios, mobile: empty }, 'desktop').value, { width: 16, height: 9 })
})

test('slider maximum height inherits from the nearest smaller viewport without saving the fallback', () => {
    const heights = normalizeConfig({ maxHeight: field({ mobile: 320 }) }).maxHeight.value
    const mobile = { source: 'mobile', value: 320 }
    assert.deepEqual(getInheritedMaxHeight(heights, 'tablet'), mobile)
    assert.deepEqual(getInheritedMaxHeight(heights, 'desktop'), mobile)
    assert.deepEqual(heights, { mobile: height(320), tablet: height(), desktop: height() })
    heights.tablet = height(480)
    assert.deepEqual(getInheritedMaxHeight(heights, 'desktop'), { source: 'tablet', value: 480 })
    heights.tablet = height()
    assert.deepEqual(getInheritedMaxHeight(heights, 'desktop'), mobile)
    heights.mobile = height()
    heights.desktop = height(640)
    for (const viewport of VIEWPORTS) {
        assert.deepEqual(getInheritedMaxHeight(heights, viewport), { source: undefined, value: null })
    }
})

test('Auto preserves entered pixels while disabled and restores them after saving and reopening', () => {
    const original = normalizeConfig({ maxHeight: field({ mobile: 320 }) }).maxHeight.value
    const entered = updateMaxHeight(original, 'tablet', { pixels: 480 })
    const enabled = updateMaxHeight(entered, 'tablet', { auto: true })
    assert.deepEqual(entered.tablet, height(480))
    const saved = normalizeConfig(toPlainClone({ maxHeight: field(enabled) })).maxHeight.value
    assert.deepEqual(saved, { mobile: height(320), tablet: height(480, true), desktop: height() })
    assert.deepEqual(getInheritedMaxHeight(saved, 'desktop'), { source: 'tablet', value: 'auto' })
    const restored = updateMaxHeight(saved, 'tablet', { auto: false })
    assert.deepEqual(restored, entered)
    assert.deepEqual(getInheritedMaxHeight(restored, 'desktop'), { source: 'tablet', value: 480 })
})

test('legacy Auto without saved pixels falls back to inheritance when switched off', () => {
    const config = normalizeConfig({ maxHeight: field({ mobile: 320, tablet: 'auto' }) })
    const heights = normalizeConfig(toPlainClone(config)).maxHeight.value
    assert.deepEqual(heights, { mobile: height(320), tablet: height(null, true), desktop: height() })
    assert.deepEqual(getInheritedMaxHeight(heights, 'desktop'), { source: 'tablet', value: 'auto' })
    const restored = updateMaxHeight(heights, 'tablet', { auto: false })
    assert.deepEqual(getInheritedMaxHeight(restored, 'desktop'), { source: 'mobile', value: 320 })
})

test('slider maximum height accepts only Auto and positive whole pixels as overrides', () => {
    const config = normalizeConfig({ maxHeight: field({ mobile: 320, desktop: 640 }) })
    assert.deepEqual(config.maxHeight, field({ mobile: height(320), tablet: height(), desktop: height(640) }))
    config.maxHeight.value.mobile = height()
    config.maxHeight.value.tablet = height(480)
    assert.deepEqual(normalizeConfig(toPlainClone(config)).maxHeight, field({ mobile: height(), tablet: height(480), desktop: height(640) }))

    const uncapped = field({ mobile: height(), tablet: height(), desktop: height() })
    assert.deepEqual(normalizeConfig({ maxHeight: { source: 'mapped', value: { desktop: 640 } } }).maxHeight, uncapped)
    for (const value of [0, -1, 1.5, Infinity, NaN, Number.MAX_SAFE_INTEGER + 1, '500px', 'Auto', 'auto ', 'none', true]) {
        assert.deepEqual(normalizeConfig({ maxHeight: field({ mobile: value }) }).maxHeight, uncapped)
        assert.deepEqual(normalizeConfig({ maxHeight: field({ desktop: { pixels: value, auto: 'true' } }) }).maxHeight, uncapped)
    }
})

test('the slider canvas keeps titled slides in order even without a usable image', () => {
    const items = normalizeConfig({ items: field([
        { title: 'Text only' },
        { title: '  ', media: { desktop: a } },
        { title: 'Mobile image', media: { mobile: a } },
        { title: 'Missing image', media: { desktop: b } },
    ]) }).items.value
    const images = new Map([[a, '/photo.jpg'], [b, null]])
    const slides = items.filter(isRenderableSlide)
    assert.deepEqual(slides.map(item => item.title), ['Text only', 'Mobile image', 'Missing image'])
    assert.deepEqual(slides.map(item => getEffectiveMedia(item.media, 'desktop', images)?.url), [undefined, '/photo.jpg', undefined])
})

test('slider images fall back to the first public image and change at explicit overrides', () => {
    const images = new Map([[a, '/a'], [b, '/b'], [c, null]])
    for (const [mobile, tablet, desktop, expected] of [
        [null, null, null, [null, null, null]],
        [a, null, null, ['mobile', 'mobile', 'mobile']],
        [null, b, null, ['tablet', 'tablet', 'tablet']],
        [null, null, a, ['desktop', 'desktop', 'desktop']],
        [null, b, a, ['tablet', 'tablet', 'desktop']],
        [a, c, b, ['mobile', 'mobile', 'desktop']],
        [a, b, a, ['mobile', 'tablet', 'desktop']],
    ]) {
        const media = Object.freeze({ mobile, tablet, desktop })
        assert.deepEqual(VIEWPORTS.map(key => getEffectiveMedia(media, key, images)?.source ?? null), expected)
    }
})

test('normalization strips entities, repairs IDs, ignores mapped fields and validates timers', () => {
    const raw = {
        autoplay: field('false'),
        aspectRatio: { source: 'mapped', value: { mobile: { width: 1, height: 1 } } },
        items: field([false, [], null, { id: a, title: 'First', media: { mobile: a, tablet: { id: b }, other: c } },
            { id: a, headingTag: 'script', title: 2, linkType: 'bad', linkStyle: 'bad', newTab: 'false' }, {}]),
    }
    const config = normalizeConfig(raw)
    const items = config.items.value
    assert.equal(items.length, 3)
    assert.equal(new Set(items.map(item => item.id)).size, 3)
    assert.equal(items[0].id, a)
    assert.deepEqual(items[0].media, { mobile: a, tablet: null, desktop: null })
    assert.deepEqual(items[1], { ...getDefaultConfig().items.value[0], id: items[1].id })
    assert.equal(config.autoplay.value, false)
    assert.deepEqual(config.aspectRatio.value.mobile, empty)
    assert.equal(normalizeConfig({ items: { ...raw.items, source: 'mapped' } }).items.value.length, 1)
    for (const value of [0, -1, 1.2, Infinity, NaN, 2147483648, null, '123']) {
        assert.equal(normalizeConfig({ autoplayInterval: field(value) }).autoplayInterval.value, 5000)
    }
    assert.equal(normalizeConfig({ autoplayInterval: field(3200) }).autoplayInterval.value, 3200)
})

test('normalization keeps only the active link target and accepts each heading level', () => {
    const targets = { productId: a, categoryId: b, landingPageId: c, url: '/specials' }
    for (const [linkType, key] of Object.entries({ product: 'productId', category: 'categoryId', landing_page: 'landingPageId', url: 'url', none: null })) {
        const [item] = normalizeConfig({ items: field([{ ...targets, linkType, newTab: true, linkStyle: 'button', buttonLabel: 'Go' }]) }).items.value
        for (const field of Object.keys(targets)) {
            assert.equal(item[field], field === key ? targets[field] : field === 'url' ? '' : null)
        }
        assert.equal(item.newTab, true)
        assert.equal(item.linkStyle, 'button')
        assert.equal(item.buttonLabel, 'Go')
    }
    for (const headingTag of ['h1', 'h2', 'h3', 'h4', 'h5', 'h6']) {
        assert.equal(normalizeConfig({ items: field([{ headingTag }]) }).items.value[0].headingTag, headingTag)
    }
})

test('reordering preserves identity, removal persists an empty list and datasets are slot-specific', () => {
    const start = Object.freeze(getDefaultConfig().items.value)
    const added = Object.freeze(addItem(start))
    assert.notEqual(added[0].id, added[1].id)
    assert.equal(moveItem(added, 0, -1), added)
    assert.equal(moveItem(added, 1, 1), added)
    const moved = moveItem(added, 1, -1)
    assert.deepEqual(moved, [added[1], added[0]])
    assert.deepEqual(removeItem(moved, added[1].id), start)
    assert.deepEqual(normalizeConfig({ items: field(removeItem(start, start[0].id)) }).items, field([]))
    globalThis.window = { location: { search: '' } }
    assert.equal(getDatasetId(), 'views-slider__config-element')
    window.location.search = '?elementId=second'
    assert.equal(getDatasetId(), 'views-slider__config-element__second')
})
