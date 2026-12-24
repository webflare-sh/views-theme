import assert from 'node:assert/strict'
import { registerHooks } from 'node:module'
import { test } from 'node:test'
import { imageFileName } from '../../../src/Resources/app/meteor-app/src/cms/shared/media.ts'

const ui = { mediaModal: {} }
const hooks = {}
globalThis.mediaPickerModules = {
    ui,
    ref: value => ({ value }),
    onBeforeUnmount: callback => { hooks.unmount = callback },
    watch: (_, callback) => { hooks.change = callback },
}
const loader = registerHooks({
    resolve(name, context, next) {
        if (name !== 'vue' && name !== '@shopware-ag/meteor-admin-sdk') return next(name, context)
        return { shortCircuit: true, url: 'data:text/javascript,export const { ui, ref, onBeforeUnmount, watch } = globalThis.mediaPickerModules' }
    },
})
const { useMediaPicker } = await import('../../../src/Resources/app/meteor-app/src/cms/shared/useMediaPicker.ts')
loader.deregister()
delete globalThis.mediaPickerModules

const image = { id: 'a'.repeat(32), url: '/photo.jpg', mimeType: 'image/jpeg' }

function field(id = null) {
    const dialogs = []
    const updates = []
    ui.mediaModal.open = async options => { dialogs.push(options) }
    const picker = useMediaPicker(() => id, value => updates.push(value))
    return { picker, dialogs, updates }
}

test('upload and library use Shopware single image selection and return only the UUID', async () => {
    for (const tab of ['upload', 'library']) {
        const { picker, dialogs, updates } = field()
        await picker.open(tab)
        assert.equal(picker.opening.value, null)
        const [dialog] = dialogs
        assert.equal(dialog.defaultTab, tab)
        assert.equal(dialog.entityContext, 'cms_page')
        assert.equal(dialog.fileAccept, 'image/*')
        assert.equal(dialog.allowMultiSelect, false)
        assert.deepEqual(updates, [])
        dialog.callback([image])
        assert.deepEqual(updates, [image.id])
    }
})

test('cancel and invalid selections leave the assigned image intact, then allow replacement', async () => {
    const { picker, dialogs, updates } = field('b'.repeat(32))
    await picker.open('upload')
    dialogs[0].callback([])
    assert.equal(picker.error.value, null)
    for (const invalid of [[{ ...image, private: true }], [{ ...image, mimeType: 'video/mp4' }], [image, image]]) {
        await picker.open('library')
        dialogs.at(-1).callback(invalid)
        assert.equal(picker.error.value, 'invalidImage')
    }
    assert.deepEqual(updates, [])
    await picker.open('upload')
    dialogs.at(-1).callback([image])
    assert.equal(picker.error.value, null)
    assert.deepEqual(updates, [image.id])
})

test('only explicit assignments can be removed and stale dialogs cannot change the field', async () => {
    const inherited = field()
    inherited.picker.remove()
    assert.deepEqual(inherited.updates, [])
    const { picker, dialogs, updates } = field('b'.repeat(32))
    await picker.open('library')
    await picker.open('upload')
    dialogs[0].callback([image])
    picker.remove()
    dialogs[1].callback([image])
    await picker.open('library')
    hooks.change()
    dialogs[2].callback([image])
    await picker.open('library')
    hooks.unmount()
    dialogs[3].callback([image])
    assert.deepEqual(updates, [null])
})

test('a failed dialog request can be retried and simultaneous opens are ignored', async () => {
    const { picker, dialogs, updates } = field()
    const open = ui.mediaModal.open
    ui.mediaModal.open = async () => { throw new Error('SDK unavailable') }
    await picker.open('upload')
    assert.equal(picker.error.value, 'openFailed')
    ui.mediaModal.open = open
    await Promise.all([picker.open('library'), picker.open('upload')])
    assert.equal(dialogs.length, 1)
    assert.equal(picker.error.value, null)
    dialogs[0].callback([image])
    assert.deepEqual(updates, [image.id])
})

test('preview filenames tolerate invalid encoding and omit URL parameters', () => {
    assert.equal(imageFileName('https://cdn.example/media/Summer%20sale.jpg?ts=123#image'), 'Summer sale.jpg')
    assert.equal(imageFileName('/media/50%.png'), '50%.png')
})
