/**
 * @module @views-theme/modules/shared/ajax-form
 */

import { fetchResponse } from '@views-theme/modules/shared/http.js'
import { getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * Core captcha plugins call `form.submit()` after a token check (no second
 * submit event) unless a PluginManager form plugin exposes `sendAjaxFormSubmit`.
 * Honeypot does not take over the submit.
 */
const CAPTCHA_OWNS_SUBMIT = [
    '[data-basic-captcha="true"]',
    '[data-google-re-captcha-v2="true"]',
    '[data-google-re-captcha-v3="true"]',
]

/**
 * @extends {ShopwareComponent}
 */
export default class AjaxForm extends ShopwareComponent {
    static options = {
        submitEvent: 'ViewsTheme:Form:Handler:Submit',
        handlerComponent: 'ViewsTheme:Form:Handler',
        messagesComponent: 'ViewsTheme:Newsletter:Form:Messages',
    }

    init() {
        this.form = this.el.querySelector('form')
        this._posting = false
        if (this.form) {
            // Scoped to this form instance: the core captcha plugins finish with a native
            // `form.submit()` (no submit event, no theme hook), which would navigate to the
            // JSON-only route. Restored in `destroy()`.
            this.form.submit = () => this._post()
        }
        this._onHandlerSubmit = this._onHandlerSubmit.bind(this)
        window.Shopware.on(this.options.submitEvent, this._onHandlerSubmit)
    }

    destroy() {
        window.Shopware.off(this.options.submitEvent, this._onHandlerSubmit)
        if (this.form && Object.prototype.hasOwnProperty.call(this.form, 'submit')) {
            delete this.form.submit
        }
    }

    /**
     * @param {{ el?: Element, form?: HTMLFormElement }} payload
     */
    _onHandlerSubmit(payload) {
        const form = payload?.form || payload?.el
        if (!(form instanceof HTMLFormElement) || form !== this.form) {
            return
        }
        if (this._captchaOwnsSubmit()) {
            return
        }

        this._post()
    }

    /**
     * @returns {boolean}
     */
    _captchaOwnsSubmit() {
        if (!this.form) {
            return false
        }

        return CAPTCHA_OWNS_SUBMIT.some((selector) => this.form.querySelector(selector))
    }

    async _post() {
        if (!this.form || this._posting) {
            return
        }

        this._posting = true
        const handler = getInstanceByElement(this.options.handlerComponent, this.form)
        handler?.setSubmitting(true)

        let data
        try {
            const response = await fetchResponse(this.form.action, {
                method: 'POST',
                body: new FormData(this.form),
            })
            data = await response.json()
        } catch {
            // Keep the fields on network failures and non-JSON responses.
            data = null
        } finally {
            this._posting = false
            this.form.dispatchEvent(new CustomEvent('onFormResponse', { detail: JSON.stringify(data) }))
            this.form.dispatchEvent(new CustomEvent('removeLoader'))
        }

        this._handleResponse(data)
    }

    /**
     * @param {Array<{ type: string, alert: string }>|null} items
     * @returns {Element|undefined} Confirmation on success.
     */
    _handleResponse(items) {
        if (!Array.isArray(items) || !items.length) {
            return
        }

        const messages = this.el.querySelector(`[data-component="${this.options.messagesComponent}"]`)
        const instance = getInstanceByElement(this.options.messagesComponent, messages)
        if (!instance) {
            return
        }

        instance.show(items)
        // A persisted subscription includes an info alert and keeps the fields.
        if (items.every((item) => item?.type === 'success')) {
            this.form.reset()
            return messages
        }
    }
}
