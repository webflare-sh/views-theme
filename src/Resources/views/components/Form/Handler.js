import { isCaptchaControl, isFormControl, setInvalidChrome } from '@views-theme/modules/shared/form.js'
import { isRecaptchaConsentMissing } from '@views-theme/modules/cookie/consent.js'
import { rememberAuth } from '@views-theme/modules/analytics/auth.js'
import { isEnabled, track } from '@views-theme/modules/analytics/ga4.js'

/**
 * @extends {ShopwareComponent}
 */
export default class FormHandler extends ShopwareComponent {
    static options = {
        preventNative: false,
        authAction: null,
        submitEvent: 'ViewsTheme:Form:Handler:Submit',
    }

    init() {
        this.el.noValidate = true
        this._onSubmit = this._onSubmit.bind(this)
        this._onInput = this._onInput.bind(this)
        this._onRemoveLoader = this._onRemoveLoader.bind(this)
        this.el.addEventListener('submit', this._onSubmit)
        this.el.addEventListener('removeLoader', this._onRemoveLoader)
        this.el.addEventListener('input', this._onInput)
        this.el.addEventListener('change', this._onInput)
        this._associated = this._fields().filter((field) => !this.el.contains(field))
        this._associated.forEach((field) => {
            field.addEventListener('input', this._onInput)
            field.addEventListener('change', this._onInput)
        })
        this._syncConfirmValidity()
    }

    destroy() {
        this.el.removeEventListener('submit', this._onSubmit)
        this.el.removeEventListener('removeLoader', this._onRemoveLoader)
        this.el.removeEventListener('input', this._onInput)
        this.el.removeEventListener('change', this._onInput)
        this._associated?.forEach((field) => {
            field.removeEventListener('input', this._onInput)
            field.removeEventListener('change', this._onInput)
        })
    }

    /**
     * @param {boolean} submitting
     */
    setSubmitting(submitting) {
        const buttons = new Set([
            ...this.el.querySelectorAll('button[type="submit"]'),
            ...this._fields().filter((el) => el instanceof HTMLButtonElement && el.type === 'submit'),
        ])
        buttons.forEach((button) => {
            button.disabled = submitting
            if (submitting) {
                button.setAttribute('aria-busy', 'true')
            } else {
                button.removeAttribute('aria-busy')
            }
        })
    }

    /**
     * @param {SubmitEvent} event
     */
    _onSubmit(event) {
        if (!(event.target instanceof HTMLFormElement) || event.target !== this.el) {
            return
        }

        this._syncConfirmValidity()

        // Hidden inputs owned by the core captcha plugins (basic captcha check, reCAPTCHA token)
        // are filled by those plugins after their own check, so they never block here.
        if (this._fields().some((field) => isFormControl(field) && !isCaptchaControl(field) && !field.checkValidity())) {
            event.preventDefault()
            this._syncInvalidChrome()
            this.el.reportValidity()
            return
        }

        if (!this._checkRecaptchaConsent()) {
            event.preventDefault()
            return
        }

        // A core captcha plugin cancelled the submit in the capture phase and submits the form
        // itself once its token is ready, so the buttons stay usable.
        if (event.defaultPrevented) {
            return
        }

        this.setSubmitting(true)
        window.Shopware.emit(this.options.submitEvent, { el: this.el, form: this.el })

        if (this.options.preventNative) {
            event.preventDefault()
        }

        if (this.options.authAction && !event.defaultPrevented && isEnabled()) {
            this._trackAuth()
        }
    }

    _trackAuth() {
        switch (this.options.authAction) {
            case 'login':
                rememberAuth('login')
                break
            case 'convert':
                rememberAuth('sign_up')
                break
            case 'register': {
                const account = this.el.elements.namedItem('createCustomerAccount')
                if (account?.checked || account?.type === 'hidden') {
                    rememberAuth('sign_up')
                }
                track('add_shipping_info')
                break
            }
        }
    }

    /**
     * Core contract: the basic captcha dispatches `removeLoader` on the form when its check fails.
     */
    _onRemoveLoader() {
        this.setSubmitting(false)
    }

    /**
     * Same gate as core form validation: with the default cookie consent the reCAPTCHA plugins
     * only load after the technically required cookies are accepted, so no token can exist yet.
     * Shows the consent message and the cookie bar.
     *
     * @returns {boolean} false when the submit must be blocked
     */
    _checkRecaptchaConsent() {
        const fields = this._fields().filter((field) => field.getAttribute('data-validation') === 'grecaptcha')
        const missing = fields.length > 0 && isRecaptchaConsentMissing()

        fields.forEach((field) => {
            const message = field.closest('[data-google-re-captcha-v2], [data-google-re-captcha-v3]')
                ?.querySelector('[data-captcha-consent-message]')
            if (message) {
                message.hidden = !missing
            }
        })

        if (missing) {
            document.dispatchEvent(new CustomEvent('showCookieBar'))
        }

        return !missing
    }

    /**
     * @param {Event} event
     */
    _onInput(event) {
        const field = event.target
        if (!(field instanceof HTMLElement) || field.form !== this.el) {
            return
        }
        if (!isFormControl(field)) {
            return
        }

        this._syncConfirmValidity()
        setInvalidChrome(field, !field.checkValidity())
    }

    /**
     * @returns {Array<Element>}
     */
    _fields() {
        return Array.from(this.el.elements)
    }

    _syncConfirmValidity() {
        this._fields().forEach((field) => {
            if (!isFormControl(field) || !field.hasAttribute('data-confirm-for')) {
                return
            }
            const otherId = field.getAttribute('data-confirm-for')
            const other = otherId ? document.getElementById(otherId) : null
            if (!isFormControl(other)) {
                field.setCustomValidity('')
                return
            }

            const message = field.getAttribute('data-confirm-message') || field.validationMessage || ' '
            field.setCustomValidity(field.value === other.value ? '' : message)
        })
    }

    _syncInvalidChrome() {
        this._fields().forEach((field) => {
            if (isFormControl(field) && !isCaptchaControl(field)) {
                setInvalidChrome(field, !field.checkValidity())
            }
        })
    }
}
