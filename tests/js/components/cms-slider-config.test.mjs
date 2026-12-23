import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
    addItem,
    getDatasetId,
    getDefaultConfig,
    getEffectiveMedia,
    getInheritedRatio,
    moveItem,
    normalizeConfig,
    removeItem,
    toPlainClone,
    VIEWPORTS,
} from '../../../src/Resources/app/meteor-app/src/cms/slider/types.ts'

const field = value => ({ source: 'static', value })
const empty = { width: null, height: null }
const a = 'a'.repeat(32)
const b = 'b'.repeat(32)
const c = 'c'.repeat(32)

test('slider starts with one blank slide, separate ratios and autoplay disabled', () => {
    const config = getDefaultConfig()
    assert.deepEqual(config.autoplay, field(false))
    assert.deepEqual(config.autoplayInterval, field(5000))
    assert.deepEqual(config.aspectRatio, field({ mobile: empty, tablet: empty, desktop: empty }))
    assert.notEqual(config.aspectRatio.value.mobile, config.aspectRatio.value.tablet)
    const [item] = config.items.value
    assert.match(item.id, /^[0-9a-f]{32}$/)
    assert.deepEqual(config.items, field([{
        id: item.id, title: '', description: '', headingTag: 'h2',
        media: { mobile: null, tablet: null, desktop: null },
        linkType: 'none', url: '', categoryId: null, productId: null, landingPageId: null,
        linkStyle: 'full', buttonLabel: '', newTab: false,
    }]))
    assert.deepEqual(normalizeConfig(toPlainClone(config)), config)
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
