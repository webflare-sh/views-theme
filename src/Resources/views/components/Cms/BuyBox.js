import { parseHtmlRoot } from '@views-theme/modules/shared/dom.js'
import { mountComponents } from '@views-theme/modules/shared/component.js'

/**
 * CMS buy box: swaps in the buy box markup of the switched variant
 * (loaded by `Product:Configurator` from `frontend.cms.buybox.switch`).
 *
 * @extends {ShopwareComponent}
 */
export default class CmsBuyBox extends ShopwareComponent {
    static options = {
        elementId: null,
        replaceEvent: 'ViewsTheme:Cms:BuyBox:Replace',
    }

    init() {
        this._onReplace = this._onReplace.bind(this)
        window.Shopware.on(this.options.replaceEvent, this._onReplace)
    }

    destroy() {
        window.Shopware.off(this.options.replaceEvent, this._onReplace)
    }

    /**
     * @param {{ elementId?: string, html?: string, focusId?: string|null }} payload
     */
    _onReplace(payload) {
        if (!payload || !this.options.elementId || payload.elementId !== this.options.elementId) {
            return
        }

        const root = parseHtmlRoot(payload.html || '')
        if (!root) {
            return
        }

        this.el.replaceChildren(root)
        void this._mount(root, payload.focusId || null)
    }

    /**
     * @param {Element} root
     * @param {string|null} focusId
     */
    async _mount(root, focusId) {
        await mountComponents(root)

        if (focusId) {
            document.getElementById(focusId)?.focus()
        }
    }
}
