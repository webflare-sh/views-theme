import {
    abortRequest,
    beginRequest,
    eventEl,
    fetchText,
    mountComponents,
} from '@views-theme/modules/lazy-shell.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'

/**
 * @extends {ShopwareComponent}
 *
 * Product page expands the full label in place.
 * Line items load the storefront route into the modal on each open.
 */
export default class ProductGaranLabel extends ShopwareComponent {
    static options = {
        mode: 'modal',
        url: '',
        bodyId: '',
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
        if (this.options.mode === 'inline') {
            this._onInlineClick = this._onInlineClick.bind(this)
            this.el.addEventListener('click', this._onInlineClick)
            return
        }

        this._onOpen = this._onOpen.bind(this)
        this._onClose = this._onClose.bind(this)
        window.Shopware.on(this.options.openEvent, this._onOpen)
        window.Shopware.on(this.options.closeEvent, this._onClose)
    }

    destroy() {
        if (this.options.mode === 'inline') {
            this.el.removeEventListener('click', this._onInlineClick)
            return
        }

        window.Shopware.off(this.options.openEvent, this._onOpen)
        window.Shopware.off(this.options.closeEvent, this._onClose)
        abortRequest(this._fetch)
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

        await this._load()
    }

    _onClose(payload) {
        const modal = this._modalEl()
        if (!modal || eventEl(payload) !== modal) {
            return
        }

        abortRequest(this._fetch)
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
        // The core pseudo-modal response includes a title already supplied by our modal header.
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
        if (!id) {
            return null
        }

        return this.el.querySelector(`#${id}`)
    }

    _within(root, node) {
        return Boolean(node) && (root === node || root.contains(node))
    }
}
