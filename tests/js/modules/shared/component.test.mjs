import { afterEach, beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

import { mountComponents } from '@views-theme/modules/shared/component.js'

/**
 * Minimal element: `data-component`, descendants in document order, `isConnected`.
 *
 * @param {string|null} componentName
 * @param {object[]} [children]
 */
function createEl(componentName, children = []) {
    return {
        children,
        isConnected: true,
        getAttribute(attr) {
            return attr === 'data-component' ? componentName : null
        },
        querySelectorAll(selector) {
            assert.equal(selector, '[data-component]')
            const found = []
            const walk = (nodes) => {
                for (const node of nodes) {
                    if (node.getAttribute('data-component')) {
                        found.push(node)
                    }
                    walk(node.children)
                }
            }
            walk(this.children)
            return found
        },
    }
}

/**
 * @param {{ loads?: Record<string, Promise<(new () => object) | undefined>>, throws?: string[] }} [options]
 */
function installShopware({ loads = {}, throws = [] } = {}) {
    const instances = new Map()
    /** @type {string[]} */
    const mounted = []
    /** @type {string[]} */
    const imports = []

    const shopware = {
        getComponentInstanceByElement(name, el) {
            return instances.get(el)?.get(name)
        },
        getComponent(name) {
            imports.push(name)
            return loads[name] ?? Promise.resolve(class {})
        },
        initializeComponentOnElement(name, component, el) {
            const existing = this.getComponentInstanceByElement(name, el)
            if (existing) {
                return existing
            }
            if (throws.includes(name)) {
                throw new Error(`${name} constructor failed`)
            }
            const instance = new component()
            const byName = instances.get(el) ?? new Map()
            byName.set(name, instance)
            instances.set(el, byName)
            mounted.push(name)
            return instance
        },
    }

    globalThis.window = { Shopware: shopware }

    return { shopware, mounted, imports }
}

describe('shared/component mountComponents', () => {
    /** @type {typeof console.error} */
    let consoleError
    /** @type {unknown[][]} */
    let errors

    beforeEach(() => {
        consoleError = console.error
        errors = []
        console.error = (...args) => {
            errors.push(args)
        }
    })

    afterEach(() => {
        console.error = consoleError
        delete globalThis.window
    })

    it('mounts the root and nested components after a slow (cold) import', async () => {
        const shell = Promise.resolve(class {})
        const chunk = Promise.withResolvers()
        const { shopware, mounted } = installShopware({ loads: { Shell: shell, Panel: chunk.promise } })
        const panel = createEl('Panel')
        const root = createEl('Shell', [createEl(null, [panel])])

        const pending = mountComponents(root)
        await shell
        assert.deepEqual(mounted, [])
        chunk.resolve(class {})
        await pending

        assert.ok(shopware.getComponentInstanceByElement('Shell', root))
        assert.ok(shopware.getComponentInstanceByElement('Panel', panel))
    })

    it('instantiates in document order even when a child chunk resolves first', async () => {
        const shell = Promise.withResolvers()
        const panel = Promise.withResolvers()
        const { mounted, imports } = installShopware({ loads: { Shell: shell.promise, Panel: panel.promise } })
        const root = createEl('Shell', [createEl('Panel'), createEl('Close')])

        const pending = mountComponents(root)
        assert.ok(imports.includes('Panel'))
        panel.resolve(class {})
        await panel.promise
        assert.deepEqual(mounted, [])
        shell.resolve(class {})
        await pending

        assert.deepEqual(mounted, ['Shell', 'Panel', 'Close'])
    })

    it('imports each component name once', async () => {
        const { imports } = installShopware()
        const root = createEl('List', [createEl('Item'), createEl('Item'), createEl('Item')])

        await mountComponents(root)

        assert.deepEqual(imports.sort(), ['Item', 'List'])
    })

    it('limits mounting to the given component names', async () => {
        const { mounted, imports } = installShopware()
        const root = createEl('Results', [createEl('Pagination'), createEl('ProductBox')])

        await mountComponents(root, ['Pagination', 'Sorting'])

        assert.deepEqual(mounted, ['Pagination'])
        assert.deepEqual(imports, ['Pagination'])
    })

    it('reuses instances the MutationObserver already created', async () => {
        const { shopware, mounted } = installShopware()
        const root = createEl('Shell')
        const existing = shopware.initializeComponentOnElement('Shell', class {}, root)

        await mountComponents(root)

        assert.equal(shopware.getComponentInstanceByElement('Shell', root), existing)
        assert.deepEqual(mounted, ['Shell'])
    })

    it('skips nodes removed from the document while chunks load', async () => {
        const shell = Promise.withResolvers()
        const { mounted } = installShopware({ loads: { Shell: shell.promise } })
        const root = createEl('Shell')

        const pending = mountComponents(root)
        root.isConnected = false
        shell.resolve(class {})
        await pending

        assert.deepEqual(mounted, [])
    })

    it('skips a missing component when getComponent resolves to undefined', async () => {
        const { shopware, mounted } = installShopware({ loads: { Broken: Promise.resolve(undefined) } })
        const broken = createEl('Broken')
        const root = createEl('Shell', [broken])

        await mountComponents(root)

        assert.deepEqual(mounted, ['Shell'])
        assert.equal(shopware.getComponentInstanceByElement('Broken', broken), undefined)
        assert.equal(errors.length, 0)
    })

    it('keeps mounting siblings when a component import rejects', async () => {
        const { mounted } = installShopware({
            loads: { Broken: import('data:text/javascript,throw new Error("Broken module")') },
        })
        const root = createEl('Shell', [createEl('Broken'), createEl('Close')])

        await mountComponents(root)

        assert.deepEqual(mounted, ['Shell', 'Close'])
        assert.equal(errors.length, 1)
        assert.match(errors[0][0], /Broken/)
        assert.equal(errors[0][1].message, 'Broken module')
    })

    it('keeps mounting siblings when one constructor throws', async () => {
        const { mounted } = installShopware({ throws: ['Broken'] })
        const root = createEl('Shell', [createEl('Broken'), createEl('Close')])

        await mountComponents(root)

        assert.deepEqual(mounted, ['Shell', 'Close'])
        assert.equal(errors.length, 1)
    })

    it('is a no-op for a missing or detached root', async () => {
        const { imports } = installShopware()
        const detached = createEl('Shell')
        detached.isConnected = false

        await mountComponents(null)
        await mountComponents(undefined)
        await mountComponents(detached)

        assert.deepEqual(imports, [])
    })

    it('is a no-op without window.Shopware', async () => {
        globalThis.window = {}

        await mountComponents(createEl('Shell'))
    })
})
