/**
 * Persist customer comment across configure reloads. Never stores TOS.
 *
 * @extends {ShopwareComponent}
 */
export default class CheckoutConfirmComment extends ShopwareComponent {
    static options = {
        customerId: null,
        fieldName: 'customerComment',
        formId: 'confirmOrderForm',
        storagePrefix: 'views-theme:checkout:comment',
        submitEvent: 'ViewsTheme:Form:Handler:Submit',
    }

    init() {
        const name = this.options.fieldName
        this._field = name ? this.el.querySelector(`[name="${CSS.escape(name)}"]`) : null
        if (!this._field || !this.options.customerId) {
            return
        }

        this._key = `${this.options.storagePrefix}:${this.options.customerId}`
        this._onInput = this._save.bind(this)
        this._onSubmit = this._onSubmit.bind(this)
        this._clearLegacy()
        this._restore()
        this._field.addEventListener('input', this._onInput)
        window.Shopware.on(this.options.submitEvent, this._onSubmit)
    }

    destroy() {
        if (this._field && this._onInput) {
            this._field.removeEventListener('input', this._onInput)
        }
        if (this._onSubmit) {
            window.Shopware.off(this.options.submitEvent, this._onSubmit)
        }
    }

    _restore() {
        try {
            const value = window.sessionStorage.getItem(this._key)
            if (value) {
                this._field.value = value
            }
        } catch {
            // private mode / blocked storage
        }
    }

    _save() {
        try {
            const value = this._field.value
            if (value) {
                window.sessionStorage.setItem(this._key, value)
            } else {
                window.sessionStorage.removeItem(this._key)
            }
        } catch {
            // private mode / blocked storage
        }
    }

    _clear() {
        try {
            window.sessionStorage.removeItem(this._key)
        } catch {
            // private mode / blocked storage
        }
    }

    _clearLegacy() {
        try {
            window.localStorage.removeItem(this._key)
        } catch {
            // private mode / blocked storage
        }
    }

    /**
     * @param {{ el?: Element, form?: HTMLFormElement }} [payload]
     */
    _onSubmit(payload) {
        const submittedForm = payload?.form || payload?.el
        const confirmForm = this._confirmForm()
        if (!submittedForm || !confirmForm || submittedForm !== confirmForm) {
            return
        }

        this._clear()
    }

    /**
     * @returns {Element|null}
     */
    _confirmForm() {
        if (this._field?.form) {
            return this._field.form
        }

        return this.options.formId ? document.getElementById(this.options.formId) : null
    }
}
