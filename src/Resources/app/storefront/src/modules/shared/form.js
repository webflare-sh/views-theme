/**
 * @module @views-theme/modules/shared/form
 */

/**
 * @typedef {{ required: boolean, disabledByUs: boolean }} FieldToggleState
 */

/** @type {WeakMap<Element, FieldToggleState>} */
const toggleState = new WeakMap()

/**
 * @param {Element|null|undefined} field
 * @returns {field is HTMLInputElement|HTMLSelectElement|HTMLTextAreaElement}
 */
export function isFormControl(field) {
    return field instanceof HTMLInputElement
        || field instanceof HTMLSelectElement
        || field instanceof HTMLTextAreaElement
}

/**
 * Hidden inputs owned by the core captcha plugins (`data-validate-hidden` inside a captcha
 * root): the basic captcha check input and the reCAPTCHA token inputs.
 *
 * @param {Element|null|undefined} field
 * @returns {boolean}
 */
export function isCaptchaControl(field) {
    return isFormControl(field)
        && field.hasAttribute('data-validate-hidden')
        && Boolean(field.closest('[data-basic-captcha], [data-google-re-captcha-v2], [data-google-re-captcha-v3]'))
}

/**
 * @param {Element|null|undefined} field
 * @param {boolean} required
 */
export function setRequired(field, required) {
    if (!isFormControl(field)) {
        return
    }
    field.required = required
    if (required) {
        field.setAttribute('aria-required', 'true')
    } else {
        field.removeAttribute('aria-required')
    }
}

/**
 * @param {Element|null|undefined} field
 * @param {string|null|undefined} pattern
 */
export function setPattern(field, pattern) {
    if (!isFormControl(field)) {
        return
    }
    if (typeof pattern === 'string' && pattern !== '') {
        field.setAttribute('pattern', pattern)
    } else {
        field.removeAttribute('pattern')
    }
}

/**
 * @param {Element|null|undefined} field
 * @param {boolean} enabled
 */
export function setFieldEnabled(field, enabled) {
    if (!(isFormControl(field) || field instanceof HTMLButtonElement)) {
        return
    }

    const state = toggleState.get(field) ?? { required: false, disabledByUs: false }

    if (enabled) {
        if (state.disabledByUs) {
            field.disabled = false
            state.disabledByUs = false
        }
        if (state.required && isFormControl(field)) {
            setRequired(field, true)
            state.required = false
        }
        toggleState.set(field, state)
        return
    }

    if (isFormControl(field) && field.required) {
        state.required = true
        setRequired(field, false)
    }
    if (!field.disabled) {
        field.disabled = true
        state.disabledByUs = true
    }
    toggleState.set(field, state)
}

/**
 * @param {Element|null|undefined} field
 * @param {boolean} invalid
 */
export function setInvalidChrome(field, invalid) {
    if (!isFormControl(field) || field.disabled) {
        return
    }
    field.classList.toggle('is-invalid', invalid)
    if (invalid) {
        field.setAttribute('aria-invalid', 'true')
    } else {
        field.removeAttribute('aria-invalid')
    }
}
