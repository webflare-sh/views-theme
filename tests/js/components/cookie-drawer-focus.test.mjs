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
<div id="vi-cookie-drawer" data-component="ViewsTheme:Drawer" role="dialog" tabindex="-1">
    <button type="button">Close</button>
    <button type="submit" name="action" value="save">Save</button>
</div>`

describe('Cookie drawer focus', () => {
    let CookieBar
    let CookieManagerAction
    let Drawer

    beforeEach(installDrawerGlobals)

    beforeEach(async (t) => {
        t.mock.method(globalThis, 'fetch', async (url) => {
            const href = String(url)
            const manager = href.includes('/vi/cookie/manager')
            return {
                ok: true,
                status: 200,
                text: async () => (manager ? DRAWER_HTML : ''),
                json: async () => ({
                    hash: 'same',
                    languageId: 'lang',
                    elements: [{ cookie: 'optional', value: '1', isRequired: false }],
                }),
            }
        })

        ;({ default: CookieBar } = await import('../../../src/Resources/views/components/Cookie/Bar.js'))
        ;({ default: CookieManagerAction } = await import(
            '../../../src/Resources/views/components/Cookie/Manager/Action.js'
        ))
        ;({ default: Drawer } = await import('../../../src/Resources/views/components/Drawer.js'))
    })

    /**
     * @param {ReturnType<typeof installDom>} dom
     */
    function mountPair(dom) {
        document.cookie = ''
        dom.body.style.paddingBottom = '6px'
        const shopware = installShopware({ 'ViewsTheme:Drawer': Drawer })
        const actionEl = createEl('button', {
            type: 'button',
            'data-component': 'ViewsTheme:Cookie:Manager:Action',
        })
        const barEl = createEl('div', {
            'data-component': 'ViewsTheme:Cookie:Bar',
            hidden: '',
        })
        barEl.getBoundingClientRect = () => ({ height: 64 })
        const inner = barEl.appendChild(createEl('section', { role: 'region', tabindex: '-1' }))
        inner.appendChild(createEl('div'))
        const actions = inner.appendChild(createEl('div'))
        actions.appendChild(actionEl)
        actions.appendChild(createEl('button', { type: 'button', name: 'action', value: 'deny' }))
        actions.appendChild(createEl('button', { type: 'button', name: 'action', value: 'accept' }))
        dom.body.appendChild(barEl)

        const action = new CookieManagerAction(actionEl, {
            managerUrl: 'https://shop.test/vi/cookie/manager',
            consentUrl: 'https://shop.test/vi/cookie/consent',
        })
        const bar = new CookieBar(barEl, {
            groupsUrl: 'https://shop.test/cookie/groups',
            linkHref: '/cookie/offcanvas',
            privacyUrl: 'https://shop.test/privacy',
        })
        action.init()
        bar.init()
        shopware.register('ViewsTheme:Cookie:Manager:Action', actionEl, action)

        return { actionEl, action, barEl, bar }
    }

    for (const choice of ['deny', 'accept']) {
        it(`applies the ${choice} action and restores padding without opening the drawer`, async () => {
            const dom = installDom()
            const { barEl } = mountPair(dom)
            const updates = []
            document.$emitter = { publish: (name, data) => updates.push([name, data.optional]) }

            const button = barEl.querySelector(`button[value="${choice}"]`)
            button.dispatchEvent(clickEvent(button))
            await settle()

            assert.deepEqual(updates, [['CookieConfiguration_Update', choice === 'accept']])
            assert.equal(barEl.hidden, true)
            assert.equal(dom.body.style.paddingBottom, '6px')
            assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        })
    }

    it('does not move focus when the bar appears, then moves it into the drawer from the bar button', async () => {
        const dom = installDom()
        const { actionEl, bar } = mountPair(dom)
        await settle()

        assert.equal(bar.el.hidden, false)
        assert.equal(dom.body.style.paddingBottom, '64px')
        assert.equal(document.activeElement, dom.body)
        assert.equal(dom.focused.length, 0)

        actionEl.focus()
        actionEl.dispatchEvent(clickEvent(actionEl))
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(bar.el.hidden, true)
        assert.equal(dom.body.style.paddingBottom, '6px')
        assert.equal(document.activeElement, drawer)
        assert.equal(drawer.contains(document.activeElement), true)
        assert.deepEqual(dom.focused.at(-1).options, { preventScroll: true })

        const buttons = drawer.querySelectorAll('button')
        const into = keyEvent('Tab')
        document.dispatchEvent(into)
        assert.equal(into.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[0])

        drawer.focus()
        const backFromShell = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(backFromShell)
        assert.equal(backFromShell.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[buttons.length - 1])

        buttons[buttons.length - 1].focus()
        const tab = keyEvent('Tab')
        document.dispatchEvent(tab)
        assert.equal(tab.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[0])

        buttons[0].focus()
        const shiftTab = keyEvent('Tab', { shiftKey: true })
        document.dispatchEvent(shiftTab)
        assert.equal(shiftTab.defaultPrevented, true)
        assert.equal(document.activeElement, buttons[buttons.length - 1])

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, actionEl)
        assert.equal(bar.el.hidden, false)
        assert.equal(dom.body.style.paddingBottom, '64px')
    })

    it('returns focus to a cookie link that opened the drawer', async () => {
        const dom = installDom()
        const { bar } = mountPair(dom)
        await settle()

        const link = createEl('a', { href: '/cookie/offcanvas' })
        dom.body.appendChild(link)
        link.focus()
        document.dispatchEvent(clickEvent(link))
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)
        assert.equal(bar.el.hidden, true)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, link)
    })

    it('returns focus to the control that emitted Manager:Request', async () => {
        const dom = installDom()
        mountPair(dom)
        await settle()

        const opener = createEl('button', { type: 'button' })
        dom.body.appendChild(opener)
        opener.focus()
        window.Shopware.emit('ViewsTheme:Cookie:Manager:Request')
        await settle()

        const drawer = document.querySelector('#vi-cookie-drawer')
        assert.ok(drawer)
        assert.equal(document.activeElement, drawer)

        document.dispatchEvent(keyEvent('Escape'))
        await settle()

        assert.equal(document.querySelector('#vi-cookie-drawer'), null)
        assert.equal(document.activeElement, opener)
    })
})
