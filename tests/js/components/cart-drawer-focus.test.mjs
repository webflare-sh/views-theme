import { beforeEach, describe, it } from 'node:test'
import assert from 'node:assert/strict'

import {
    clickEvent,
    createEl,
    installDom,
    installDrawerGlobals,
    installShopware,
    keyEvent,
    settle,
} from '../helpers/drawer-focus-fixture.mjs'

const DRAWER_HTML = `
<div id="vi-cart-drawer" data-component="ViewsTheme:Drawer" role="dialog" tabindex="-1">
    <button type="button" data-component="ViewsTheme:Close" data-component-options='{"targetComponentName":"ViewsTheme:Drawer"}'>Close</button>
    <a href="/checkout/cart">Cart</a>
</div>`

describe('Dialog focus and lifecycle', () => {
    let CartDrawerAction
    let NavigationDrawerAction
    let FilterDrawerAction
    let Drawer
    let Close

    beforeEach(installDrawerGlobals)

    beforeEach(async () => {
        ;({ default: CartDrawerAction } = await import(
            '../../../src/Resources/views/components/Cart/Drawer/Action.js'
        ))
        ;({ default: NavigationDrawerAction } = await import(
            '../../../src/Resources/views/components/Navigation/Drawer/Action.js'
        ))
        ;({ default: FilterDrawerAction } = await import(
            '../../../src/Resources/views/components/Filter/Drawer/Action.js'
        ))
        ;({ default: Drawer } = await import('../../../src/Resources/views/components/Drawer.js'))
        ;({ default: Close } = await import('../../../src/Resources/views/components/Close.js'))
    })

    /**
     * @param {{ body: Element }} dom
     */
    function mountAction(dom) {
        installShopware({
            'ViewsTheme:Drawer': Drawer,
            'ViewsTheme:Close': Close,
        })

        const template = document.createElement('template')
        template.setAttribute('id', 'vi-cart-drawer-template')
        template.innerHTML = DRAWER_HTML
        dom.body.appendChild(template)

        const actionEl = createEl('button', { type: 'button' })
        dom.body.appendChild(actionEl)

        const action = new CartDrawerAction(actionEl, {
            templateId: 'vi-cart-drawer-template',
            openOnActions: ['add'],
        })
        action.init()

        return { actionEl, action }
    }

    for (const name of ['Navigation', 'Filter', 'Address']) {
        it(`moves focus into the ${name} dialog and returns it to its own trigger`, async (t) => {
            const { body, focused } = installDom()
            const { default: Modal } = await import('../../../src/Resources/views/components/Modal.js')
            const { default: AddressAction } = await import('../../../src/Resources/views/components/Address/Manager/Action.js')
            installShopware({ 'ViewsTheme:Drawer': Drawer, 'ViewsTheme:Modal': Modal })
            const Action = { Navigation: NavigationDrawerAction, Filter: FilterDrawerAction, Address: AddressAction }[name]
            const html = name === 'Address'
                ? '<div data-component="ViewsTheme:Address:Manager"><div role="dialog" tabindex="-1" data-component="ViewsTheme:Modal"></div></div>'
                : `<div id="vi-${name.toLowerCase()}-drawer" role="dialog" tabindex="-1" data-component="ViewsTheme:Drawer"></div>`
            t.mock.method(globalThis, 'fetch', async () => new Response(html))
            const trigger = body.appendChild(createEl('button'))
            const action = new Action(trigger, { drawerUrl: '/drawer', managerUrl: '/manager' })
            action.init()
            trigger.focus()
            await action.open()

            const dialog = document.querySelector('[role="dialog"]')
            assert.ok(dialog)
            assert.equal(document.activeElement, dialog)
            document.dispatchEvent(keyEvent('Escape'))
            await settle()
            assert.equal(dialog.isConnected, false)
            assert.equal(document.activeElement, trigger)
            assert.deepEqual(focused.map(({ options }) => options.preventScroll), [true, true])
            action.destroy()
        })
    }

    it('restores only the opener of the closed modal', async () => {
        const { body } = installDom()
        const { default: Modal } = await import('../../../src/Resources/views/components/Modal.js')
        const { default: ModalOpen } = await import('../../../src/Resources/views/components/Modal/Open.js')
        installShopware({})
        const dialog = body.appendChild(createEl('div', { id: 'details', tabindex: '-1' }))
        window.Shopware.initializeComponentOnElement('ViewsTheme:Modal', Modal, dialog)
        const trigger = body.appendChild(createEl('button'))
        const other = body.appendChild(createEl('button'))
        for (const button of [trigger, other]) {
            new ModalOpen(button, { modalId: dialog.id }).init()
        }
        trigger.dispatchEvent(clickEvent(trigger))
        assert.equal(document.activeElement, dialog)
        window.Shopware.emit('ViewsTheme:Modal:Close', { el: other })
        assert.equal(document.activeElement, dialog)
        document.dispatchEvent(keyEvent('Escape'))
        await settle()
        assert.equal(document.activeElement, trigger)
    })

    for (const name of ['Drawer', 'Modal']) {
        for (const method of ['close', 'destroy']) {
            it(`cancels the ${name} opening frame on immediate ${method}`, async (t) => {
                const { body } = installDom()
                installShopware({})
                const { default: Dialog } = await import(`../../../src/Resources/views/components/${name}.js`)
                const dialog = new Dialog(body.appendChild(createEl('div')))
                dialog.init()
                let frame
                t.mock.method(globalThis, 'requestAnimationFrame', (fn) => {
                    frame = fn
                    return 42
                })
                const cancel = t.mock.method(globalThis, 'cancelAnimationFrame')
                dialog.open()
                dialog[method]()
                assert.deepEqual(cancel.mock.calls[0].arguments, [42])
                frame()
                assert.equal(dialog.el.getAttribute('data-open'), 'false')
            })
        }
    }

    it('removes a cloned shell when the drawer component cannot mount', async (t) => {
        const { action } = mountAction(installDom())
        t.mock.method(window.Shopware, 'getComponent', async () => null)
        const error = t.mock.method(console, 'error', () => {})
        await action.open()
        assert.equal(error.mock.callCount(), 1)
        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(action._drawerEl, null)
    })

    it('moves focus into the drawer from the header button and returns it on Escape', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })

        const close = drawer.querySelector('button')
        const cartLink = drawer.querySelector('a')

        const into = keyEvent('Tab')
        document.dispatchEvent(into)
        assert.equal(into.defaultPrevented, true)
        assert.equal(document.activeElement, close)

        drawer.focus()
        const backFromShell = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(backFromShell)
        assert.equal(backFromShell.defaultPrevented, true)
        assert.equal(document.activeElement, cartLink)

        cartLink.focus()
        const tab = keyEvent('Tab')
        document.dispatchEvent(tab)
        assert.equal(tab.defaultPrevented, true)
        assert.equal(document.activeElement, close)

        close.focus()
        const shiftTab = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(shiftTab)
        assert.equal(shiftTab.defaultPrevented, true)
        assert.equal(document.activeElement, cartLink)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })
    })

    it('returns focus to the header button when the close button closes the drawer', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        const close = drawer.querySelector('button')
        close.focus()
        close.dispatchEvent(clickEvent(close))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
    })

    it('moves focus into the drawer after add-to-cart and returns it to that button', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)
        const addButton = createEl('button', { type: 'submit' })
        dom.body.appendChild(addButton)

        addButton.focus()
        window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true, action: 'add' })
        await settle()

        const drawer = document.querySelector('#vi-cart-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.notEqual(document.activeElement, actionEl)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, addButton)
    })

    it('returns focus to the header button when the add-to-cart button was re-rendered', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)
        const addButton = createEl('button', { type: 'submit' })
        dom.body.appendChild(addButton)

        addButton.focus()
        window.Shopware.emit('ViewsTheme:Cart:Changed', { ok: true, action: 'add' })
        await settle()

        assert.equal(document.activeElement, document.querySelector('#vi-cart-drawer'))

        addButton.remove()
        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
    })

    it('does not move focus to the menu or filter button when the cart drawer closes', async () => {
        const dom = installDom()
        const { actionEl } = mountAction(dom)

        const navEl = createEl('button', { type: 'button', 'aria-expanded': 'false' })
        const filterEl = createEl('button', { type: 'button', 'aria-expanded': 'false' })
        dom.body.appendChild(navEl)
        dom.body.appendChild(filterEl)
        new NavigationDrawerAction(navEl, { drawerUrl: 'https://shop.test/vi/navigation' }).init()
        new FilterDrawerAction(filterEl, { drawerUrl: 'https://shop.test/vi/filter' }).init()

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        assert.equal(actionEl.getAttribute('aria-expanded'), 'true')
        assert.equal(navEl.getAttribute('aria-expanded'), 'false')
        assert.equal(filterEl.getAttribute('aria-expanded'), 'false')

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cart-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.notEqual(document.activeElement, navEl)
        assert.notEqual(document.activeElement, filterEl)
        assert.equal(navEl.getAttribute('aria-expanded'), 'false')
        assert.equal(filterEl.getAttribute('aria-expanded'), 'false')
    })
})
