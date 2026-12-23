import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
    addItem,
    getDatasetId,
    getDefaultConfig,
    moveItem,
    normalizeConfig,
    removeItem,
    toPlainClone,
} from '../../../src/Resources/app/meteor-app/src/cms/feature-items/types.ts'
import { isMediaId, isPublicImage } from '../../../src/Resources/app/meteor-app/src/cms/shared/media.ts'

const imageId = 'a'.repeat(32)
const field = value => ({ source: 'static', value })

test('feature items start blank with three independent stable IDs and preserve a cleared list', () => {
    const defaults = getDefaultConfig()
    assert.deepEqual(defaults.title, field(''))
    assert.deepEqual(defaults.elMinWidth, field(null))
    for (const config of [defaults, normalizeConfig(), normalizeConfig({ items: field(null) })]) {
        const { items } = config
        assert.equal(items.source, 'static')
        assert.equal(items.value.length, 3)
        assert.equal(new Set(items.value.map(item => item.id)).size, 3)
        for (const { id, ...content } of items.value) {
            assert.ok(id)
            assert.deepEqual(content, { title: '', description: '', mediaId: null })
        }
        assert.deepEqual(normalizeConfig(toPlainClone(config)), config)
    }
    assert.deepEqual(normalizeConfig({ items: field([]) }).items, field([]))
})

test('normalization repairs missing and duplicate keys, strips entities and rejects malformed fields', () => {
    const first = { id: 'one', title: 'First', description: '<p>Copy</p>', mediaId: imageId }
    const raw = {
        title: field('Benefits'),
        elMinWidth: field('250px'),
        items: field([
            null, false, 1, [], 'bad',
            { ...first, media: { url: '/photo.jpg' }, url: '/photo.jpg' },
            { id: 'one', title: {}, mediaId: 'invalid' },
            { description: 12, mediaId: [imageId] },
        ]),
    }
    const config = normalizeConfig(raw)
    assert.deepEqual(config.title, raw.title)
    assert.deepEqual(config.elMinWidth, field(250))
    const items = config.items.value
    assert.deepEqual(items[0], first)
    assert.equal(new Set(items.map(item => item.id)).size, 3)
    for (const { id, ...content } of items.slice(1)) {
        assert.ok(id)
        assert.deepEqual(content, { title: '', description: '', mediaId: null })
    }
    assert.deepEqual(normalizeConfig(config), config)

    const malformed = normalizeConfig({
        title: field(1),
        elMinWidth: field([]),
        items: { source: 'mapped', value: [first] },
    })
    assert.deepEqual(malformed.title, field(''))
    assert.deepEqual(malformed.elMinWidth, field(null))
    assert.ok(malformed.items.value.every(item => !item.mediaId))
})

test('adding, moving and removing items preserve keys and leave the previous order untouched', () => {
    const start = Object.freeze(getDefaultConfig().items.value)
    const [first, second, third] = start
    const added = Object.freeze(addItem(start))
    assert.equal(added.length, 4)
    assert.equal(new Set(added.map(item => item.id)).size, 4)
    assert.deepEqual(added.slice(0, 3), start)
    assert.equal(moveItem(added, 0, -1), added)
    assert.equal(moveItem(added, 3, 1), added)
    const moved = Object.freeze(moveItem(added, 3, -1))
    assert.deepEqual(moved, [first, second, added[3], third])
    assert.deepEqual(moveItem(moved, 2, 1), added)
    assert.deepEqual(removeItem(moved, second.id), [first, added[3], third])
    const cleared = start.reduce((items, item) => removeItem(items, item.id), start)
    assert.deepEqual(normalizeConfig({ items: field(cleared) }).items.value, [])
})

test('feature item datasets and plain updates are isolated per slot', () => {
    globalThis.window = { location: { search: '' } }
    assert.equal(getDatasetId(), 'views-feature-items__config-element')
    for (const id of ['first', 'second']) {
        window.location.search = '?elementId=' + id
        assert.equal(getDatasetId(), 'views-feature-items__config-element__' + id)
    }
    const original = getDefaultConfig()
    const clone = toPlainClone(original)
    clone.items.value[0].title = 'Changed'
    assert.equal(original.items.value[0].title, '')
})

test('feature items only accept public, non-spatial images with a valid media ID and URL', () => {
    const image = { id: imageId, url: '/photo.webp', private: false, mimeType: 'image/webp' }
    assert.ok(isMediaId(image.id))
    assert.ok(isPublicImage(image))
    for (const id of [null, 1, 'a', 'z'.repeat(32), imageId + ' ']) {
        assert.equal(isMediaId(id), false)
        assert.equal(isPublicImage({ ...image, id }), false)
    }
    for (const invalid of [{ private: true }, { url: ' ' }, { mimeType: 'video/mp4' }, { mediaType: { name: 'SPATIAL_OBJECT' } }]) {
        assert.equal(isPublicImage({ ...image, ...invalid }), false)
    }
})
