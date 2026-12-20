import { configure, updateConsent } from '@views-theme/modules/analytics/ga4.js'

/**
 * @extends {ShopwareComponent}
 */
export default class Analytics extends ShopwareComponent {
    init() {
        this._dispose = configure(JSON.parse(this.el.textContent))
    }

    /** @param {{ analytics?: boolean, ads?: boolean }} consent */
    updateConsent(consent) {
        updateConsent(consent)
    }

    destroy() {
        this._dispose?.()
    }
}
