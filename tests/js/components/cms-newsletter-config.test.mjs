import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
    getDatasetId,
    getDefaultConfig,
    getPanelBackground,
    normalizeConfig,
    prefersDarkText,
} from '../../../src/Resources/app/meteor-app/src/cms/newsletter/types.ts'
import { isPublicImage } from '../../../src/Resources/app/meteor-app/src/cms/shared/media.ts'

const id = 'a'.repeat(32)

test('newsletter form panel uses light text over a photo and restores the fallback contrast when removed', () => {
    assert.deepEqual(getPanelBackground('/image.jpg', '#F87060'), {
        imageUrl: '/image.jpg', backgroundColor: '', darkText: false,
    })
    assert.deepEqual(getPanelBackground(null, '#F87060'), {
        imageUrl: null, backgroundColor: '#F87060', darkText: true,
    })
    assert.deepEqual(getPanelBackground(null, '#102030'), {
        imageUrl: null, backgroundColor: '#102030', darkText: false,
    })
    assert.deepEqual(getPanelBackground(null, ''), {
        imageUrl: null, backgroundColor: '', darkText: false,
    })
})

test('newsletter config keeps formatted copy and stores only a static media ID', () => {
    const config = getDefaultConfig()
    config.title.value = 'Updates'
    config.text.value = '<p>Join <strong>today</strong></p>'
    config.media.value = id
    config.backgroundColor.value = '#F87060'
    assert.deepEqual(normalizeConfig(config), config)
    assert.deepEqual(normalizeConfig({ media: { ...config.media, url: '/image.jpg' } }).media, config.media)

    for (const media of [{ source: 'mapped', value: id }, { source: 'static', value: 'invalid' }]) {
        assert.deepEqual(normalizeConfig({
            media,
            text: { value: '<p>&nbsp;<br></p>' },
        }), getDefaultConfig())
    }
})

test('only static opaque hex colors survive normalization and clearing restores the theme default', () => {
    const defaults = getDefaultConfig()
    assert.deepEqual(defaults.backgroundColor, { source: 'static', value: '' })
    assert.deepEqual(Object.keys(defaults).sort(), ['backgroundColor', 'media', 'text', 'title'])

    for (const value of ['#AbC', '#123456', '#F87060']) {
        const backgroundColor = { source: 'static', value }
        assert.deepEqual(normalizeConfig({ backgroundColor }).backgroundColor, backgroundColor)
    }

    for (const value of ['', null, 123, ['#abc'], '#fff0', '#12345678', '#abc\n', 'red', '#fff; color:red', '</style>']) {
        assert.deepEqual(normalizeConfig({ backgroundColor: { source: 'static', value } }), defaults)
    }
    assert.deepEqual(normalizeConfig({ backgroundColor: { source: 'mapped', value: '#abc' } }), defaults)
})

test('newsletter preview chooses the higher contrast text across the luminance crossover', () => {
    for (const color of ['#fff', '#F87060', '#0F0', '#767676']) {
        assert.equal(prefersDarkText(color), true, color)
    }
    for (const color of ['#000', '#00F', '#757575']) {
        assert.equal(prefersDarkText(color), false, color)
    }
})

test('newsletter media selection requires a public image with a URL and UUID', () => {
    const image = { id, url: '/image.jpg', mimeType: 'image/jpeg' }
    assert.equal(isPublicImage(image), true)
    assert.equal(isPublicImage(null), false)
    assert.equal(isPublicImage({}), false)
    for (const invalid of [{ id: '' }, { url: '' }, { private: true }, { mimeType: 'application/pdf' }, { mimeType: null }, { mimeType: 'image/' }]) {
        assert.equal(isPublicImage({ ...image, ...invalid }), false)
    }
})

test('newsletter dataset is scoped to the current element when available', () => {
    globalThis.window = { location: { search: '?elementId=slot' } }
    assert.equal(getDatasetId(), 'views-newsletter__config-element__slot')
    window.location.search = ''
    assert.equal(getDatasetId(), 'views-newsletter__config-element')
})
