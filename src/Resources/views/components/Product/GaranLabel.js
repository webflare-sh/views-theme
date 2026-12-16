import {
    abortRequest,
    beginRequest,
    eventEl,
    fetchText,
    mountComponents,
} from '@views-theme/modules/lazy-shell.js'
import { parseHtmlFragment } from '@views-theme/modules/shared/dom.js'

/**
 * The storefront route answers with core pseudo-modal markup. Its title element
 * is the dialog title, which the theme modal already renders.
 */
const PSEUDO_MODAL_TITLE = '.js-pseudo-modal-template-title-element'

/**
 * @extends {ShopwareComponent}
 */
export default class GaranLabel extends ShopwareComponent {
    static options = {
        url: null,
        modalComponent: 'ViewsTheme:Modal',
        bodyComponent: 'ViewsTheme:Product:GaranLabel:Body',
        openEvent: 'ViewsTheme:Modal:Open',
        closeEvent: 'ViewsTheme:Modal:Close',
    }

    init() {
        this._fetch = { controller: null, seq: 0 }
        this._onOpen = this._onOpen.bind(this)
        this._onClose = this._onClose.bind(this)

        window.Shopware.on(this.options.openEvent, this._onOpen)
        window.Shopware.on(this.options.closeEvent, this._onClose)
    }

    destroy() {
        window.Shopware.off(this.options.openEvent, this._onOpen)
        window.Shopware.off(this.options.closeEvent, this._onClose)
        abortRequest(this._fetch)
    }

    /**
     * @param {unknown} payload
     */
    async _onOpen(payload) {
        const modal = this._modalEl()
        if (!modal || eventEl(payload) !== modal) {
            return
        }

        await this._load()
    }

    /**
     * @param {unknown} payload
     */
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
        if (!body || !this.options.url) {
            return
        }

        body.setAttribute('aria-busy', 'true')
        const request = beginRequest(this._fetch)

        try {
            const html = await fetchText(this.options.url, { signal: request.signal })
            if (!request.isCurrent() || !body.isConnected) {
                return
            }

            this._fill(body, html)
            await mountComponents(body)
        } catch (error) {
            if (error?.name === 'AbortError') {
                return
            }

            console.error('GaranLabel: Failed to load label', error)
        } finally {
            if (request.isCurrent() && body.isConnected) {
                body.removeAttribute('aria-busy')
            }
        }
    }

    /**
     * @param {Element} body
     * @param {string} html
     */
    _fill(body, html) {
        const fragment = parseHtmlFragment(html)
        fragment.querySelector(PSEUDO_MODAL_TITLE)?.remove()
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

    /**
     * @returns {Element|null}
     */
    _modalEl() {
        return this.el.querySelector(`[data-component="${this.options.modalComponent}"]`)
    }

    /**
     * @returns {Element|null}
     */
    _bodyEl() {
        return this.el.querySelector(`[data-component="${this.options.bodyComponent}"]`)
    }
}
