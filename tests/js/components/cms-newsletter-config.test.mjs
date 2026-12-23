import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
    getDatasetId,
    getDefaultConfig,
    isPublicImage,
    normalizeConfig,
} from '../../../src/Resources/app/meteor-app/src/cms/newsletter/types.ts'

const id = 'a'.repeat(32)

test('newsletter config keeps formatted copy and stores only a static media ID', () => {
    const config = getDefaultConfig()
    config.title.value = 'Updates'
    config.text.value = '<p>Join <strong>today</strong></p>'
    config.media.value = id
    config.mediaPosition.value = 'left'
    assert.deepEqual(normalizeConfig(config), config)
    assert.deepEqual(normalizeConfig({ media: { ...config.media, url: '/image.jpg' } }).media, config.media)

    for (const media of [{ source: 'mapped', value: id }, { source: 'static', value: 'invalid' }]) {
        assert.deepEqual(normalizeConfig({
            media,
            text: { value: '<p>&nbsp;<br></p>' },
            mediaPosition: { value: 'invalid' },
        }), getDefaultConfig())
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
