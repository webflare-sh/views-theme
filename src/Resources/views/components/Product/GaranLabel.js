import {
    abortRequest,
    beginRequest,
    eventEl,
    fetchText,
    mountComponents,
} from '@views-theme/modules/lazy-shell.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'
import {
    focusDialog,
    restoreDialogFocus,
    saveDialogFocus,
} from '@views-theme/modules/shared/drawer-focus.js'

/**
 * Product page expands the full label in place.
 * Line items load the storefront route into the modal and move focus with it.
 */
export default class ProductGaranLabel extends ShopwareComponent {
    static options = {
        mode: 'modal',
        url: '',
        modalId: '',
        bodyId: '',
        focusKey: '',
        previewId: '',
        previewButtonId: '',
        fullId: '',
        toggleId: '',
        textId: '',
        showText: '',
        hideText: '',
        modalComponent: 'ViewsTheme:Modal',
        openEvent: 'ViewsTheme:Modal:Open',
        closeEvent: 'ViewsTheme:Modal:Close',
    }

    init() {
        this._fetch = { controller: null, seq: 0 }
        this._trigger = null
        this._onOpen = this._onOpen.bind(this)
        this._onClose = this._onClose.bind(this)
        this._onClick = this._onClick.bind(this)

        const capture = this.options.mode !== 'inline'
        this.el.addEventListener('click', this._onClick, capture)

        if (capture) {
            window.Shopware.on(this.options.openEvent, this._onOpen)
            window.Shopware.on(this.options.closeEvent, this._onClose)
        }
    }

    destroy() {
        this.el.removeEventListener('click', this._onClick, this.options.mode !== 'inline')
        window.Shopware.off(this.options.openEvent, this._onOpen)
        window.Shopware.off(this.options.closeEvent, this._onClose)
        abortRequest(this._fetch)
        this._fetch.controller = null
    }

    _onClick(event) {
        if (this.options.mode === 'inline') {
            this._onInlineClick(event)
            return
        }

        const opener = event.target?.closest?.('[data-component="ViewsTheme:Modal:Open"]')
        if (!opener || !this.el.contains(opener)) {
            return
        }

        this._trigger = opener
        saveDialogFocus(this._focusKey(), opener)
    }

    _onInlineClick(event) {
        const previewButton = this._byId(this.options.previewButtonId)
        const toggle = this._byId(this.options.toggleId)
        const target = event.target

        if (previewButton && this._within(previewButton, target)) {
            event.preventDefault()
            this._toggleInline()
            toggle?.focus?.()
            return
        }

        if (toggle && this._within(toggle, target)) {
            event.preventDefault()
            this._toggleInline()
        }
    }

    _toggleInline() {
        const preview = this._byId(this.options.previewId)
        const full = this._byId(this.options.fullId)
        const toggle = this._byId(this.options.toggleId)
        const text = this._byId(this.options.textId)
        if (!preview || !full || !toggle || !text) {
            return
        }

        const expanded = toggle.getAttribute('aria-expanded') !== 'true'
        preview.hidden = expanded
        full.hidden = !expanded
        toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false')
        text.textContent = expanded ? this.options.hideText : this.options.showText
    }

    async _onOpen(payload) {
        const modal = this._modalEl()
        if (!modal || eventEl(payload) !== modal) {
            return
        }

        if (!this._trigger) {
            const active = document.activeElement
            if (active && this.el.contains(active)) {
                this._trigger = active
                saveDialogFocus(this._focusKey(), active)
            }
        }

        focusDialog(modal)
        await this._load()
    }

    _onClose(payload) {
        const modal = this._modalEl()
        if (!modal || eventEl(payload) !== modal) {
            return
        }

        const trigger = this._trigger
        this._trigger = null
        restoreDialogFocus(this._focusKey(), trigger, trigger)
        abortRequest(this._fetch)
        this._fetch.controller = null
        this._clearBody()
    }

    async _load() {
        const body = this._bodyEl()
        const url = this.options.url
        if (!body || !url) {
            return
        }

        body.setAttribute('aria-busy', 'true')
        const request = beginRequest(this._fetch)

        try {
            const html = await fetchText(url, { signal: request.signal })
            if (!request.isCurrent() || !body.isConnected) {
                return
            }

            this._fill(body, html)
            await mountComponents(body)
        } catch (error) {
            if (error?.name === 'AbortError' || !request.isCurrent()) {
                return
            }
        } finally {
            if (request.isCurrent() && body.isConnected) {
                body.removeAttribute('aria-busy')
            }
        }
    }

    _fill(body, html) {
        const fragment = parseHtmlFragment(html)
        fragment.querySelector('.js-pseudo-modal-template-title-element')?.remove()
        body.replaceChildren(...fragment.childNodes)
    }

    _clearBody() {
        const body = this._bodyEl()
        if (!body) {
            return
        }

        body.replaceChildren()
        body.removeAttribute('aria-busy')
    }

    _modalEl() {
        return this.el.querySelector(`[data-component="${this.options.modalComponent}"]`)
    }

    _bodyEl() {
        return this._byId(this.options.bodyId)
    }

    _byId(id) {
        if (!id || !/^[\w-]+$/.test(id)) {
            return null
        }

        return this.el.querySelector(`#${id}`)
    }

    _within(root, node) {
        return Boolean(node) && (root === node || root.contains(node))
    }

    _focusKey() {
        return this.options.focusKey || this.options.modalId
    }
}
