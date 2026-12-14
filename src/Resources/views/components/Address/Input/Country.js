import {
    abortRequest,
    beginRequest,
    fetchJson,
    urlWithParams,
} from '@views-theme/modules/shared/http.js'
import {
    setFieldEnabled,
    setInvalidChrome,
    setPattern,
    setRequired,
} from '@views-theme/modules/shared/form.js'

/**
 * @extends {ShopwareComponent}
 */
export default class AddressInputCountry extends ShopwareComponent {
    static options = {
        countryDataUrl: null,
        initialStateId: null,
    }

    init() {
        this._fetch = { controller: null, seq: 0 }
        this._initialStateId = typeof this.options.initialStateId === 'string'
            ? this.options.initialStateId
            : ''
        this._onCountryChange = this._onCountryChange.bind(this)
        this._onVatInput = this._onVatInput.bind(this)
        this._select = this._countrySelect()
        const form = this.el.closest('form')
        const prefix = this._prefix(this._select?.name || '')
        this._state = this._control(form, this._fieldName(prefix, 'countryStateId'))
        this._zip = this._control(form, this._fieldName(prefix, 'zipcode'))
        this._vat = this._control(form, this._vatName(prefix))
        this._select?.addEventListener('change', this._onCountryChange)
        this._vat?.addEventListener('input', this._onVatInput)
        this._apply(this._select?.value || '', { preserveState: true })
    }

    destroy() {
        this._select?.removeEventListener('change', this._onCountryChange)
        this._vat?.removeEventListener('input', this._onVatInput)
        abortRequest(this._fetch)
    }

    /**
     * @param {Event} event
     */
    _onCountryChange(event) {
        if (event.target !== this._select) {
            return
        }
        this._initialStateId = ''
        this._apply(this._select.value, { preserveState: false })
    }

    /**
     * @param {string} countryId
     * @param {{ preserveState?: boolean }} [options]
     */
    _apply(countryId, { preserveState = false } = {}) {
        const flags = this._flags()

        setRequired(this._zip, flags.requiredZip)
        setPattern(this._zip, flags.checkZipPattern ? flags.zipPattern : null)
        setRequired(this._vat, flags.requiredVat)
        setPattern(this._vat, flags.checkVatPattern ? flags.vatPattern : null)

        if (!preserveState) {
            this._revalidateFilled(this._zip)
            this._revalidateFilled(this._vat)
        }

        if (!countryId || !this.options.countryDataUrl) {
            this._setStateOptions([], flags, preserveState)
            return
        }

        const { signal, isCurrent } = beginRequest(this._fetch)
        fetchJson(urlWithParams(this.options.countryDataUrl, { countryId }), { signal })
            .then((payload) => {
                if (!isCurrent()) {
                    return
                }
                const states = this._normalizeStates(payload?.states)
                this._setStateOptions(states, flags, preserveState)
            })
            .catch(() => {
                if (!isCurrent()) {
                    return
                }
                this._setStateOptions([], flags, preserveState)
            })
    }

    /**
     * @returns {{ requiredZip: boolean, zipPattern: string, checkZipPattern: boolean, requiredState: boolean, requiredVat: boolean, vatPattern: string, checkVatPattern: boolean, displayState: boolean }}
     */
    _flags() {
        const option = this._select?.selectedOptions?.[0]

        return {
            requiredZip: option?.dataset.zipRequired === 'true',
            zipPattern: option?.dataset.zipcodePattern || '',
            checkZipPattern: option?.dataset.checkZipcodePattern === 'true',
            requiredState: option?.dataset.stateRequired === 'true',
            requiredVat: option?.dataset.vatRequired === 'true',
            vatPattern: option?.dataset.vatIdPattern || '',
            checkVatPattern: option?.dataset.checkVatIdPattern === 'true',
            displayState: option?.dataset.stateDisplayed === 'true',
        }
    }

    /**
     * Normalise VAT IDs while a pattern constraint is active so spaces or
     * lower-case input do not trigger native pattern mismatches.
     *
     * @param {Event} event
     */
    _onVatInput(event) {
        const input = event.target
        if (!(input instanceof HTMLInputElement) || !input.hasAttribute('pattern')) {
            return
        }

        const normalized = input.value.replace(/\s+/gu, '').toUpperCase()
        if (normalized === input.value) {
            return
        }

        const caretOffsetFromEnd = input.value.length - (input.selectionEnd ?? input.value.length)
        input.value = normalized
        if (typeof input.setSelectionRange === 'function') {
            const caret = Math.max(0, normalized.length - caretOffsetFromEnd)
            input.setSelectionRange(caret, caret)
        }
    }

    /**
     * Re-check already-filled controls after a country switch without touching
     * server-rendered invalid state on initial mount.
     *
     * @param {HTMLInputElement|HTMLSelectElement|null} field
     */
    _revalidateFilled(field) {
        if (!field || field.value.trim() === '') {
            return
        }
        setInvalidChrome(field, !field.checkValidity())
    }

    /**
     * @returns {HTMLSelectElement|null}
     */
    _countrySelect() {
        const select = [...this.el.querySelectorAll('select')].find((el) => (
            el instanceof HTMLSelectElement
            && (el.name === 'countryId' || el.name.endsWith('[countryId]'))
        ))

        return select instanceof HTMLSelectElement ? select : null
    }

    /**
     * @param {string} name
     * @returns {string}
     */
    _prefix(name) {
        const match = /^(.*)\[countryId\]$/.exec(name)

        return match ? match[1] : ''
    }

    /**
     * @param {string} prefix
     * @param {string} key
     * @returns {string}
     */
    _fieldName(prefix, key) {
        return prefix !== '' ? `${prefix}[${key}]` : key
    }

    /**
     * @param {string} prefix
     * @returns {string}
     */
    _vatName(prefix) {
        if (prefix === '' || prefix === 'billingAddress') {
            return 'vatIds[]'
        }

        return `${prefix}[vatIds][]`
    }

    /**
     * @param {HTMLFormElement|null} form
     * @param {string} name
     * @returns {HTMLInputElement|HTMLSelectElement|null}
     */
    _control(form, name) {
        if (!form || name === '') {
            return null
        }
        const el = form.elements.namedItem(name)

        return el instanceof HTMLInputElement || el instanceof HTMLSelectElement ? el : null
    }

    /**
     * @param {unknown} states
     * @returns {{ value: string, label: string }[]}
     */
    _normalizeStates(states) {
        const raw = states && typeof states === 'object' && Array.isArray(states.elements)
            ? states.elements
            : states
        const list = Array.isArray(raw) ? raw : Object.values(raw || {})

        return list.map((state) => {
            if (!state || typeof state !== 'object') {
                return null
            }
            const value = String(state.id || '')
            const label = String(state.translated?.name || state.name || value)

            return value ? { value, label } : null
        }).filter(Boolean)
    }

    /**
     * @param {{ value: string, label: string }[]} states
     * @param {{ requiredState?: boolean, displayState?: boolean }} flags
     * @param {boolean} preserveState
     */
    _setStateOptions(states, flags, preserveState) {
        const select = this._state
        if (!select) {
            return
        }

        const visible = (!!flags.displayState || !!flags.requiredState) && states.length > 0
        const selected = preserveState ? (select.value || this._initialStateId) : ''
        this._initialStateId = ''
        const placeholder = select.querySelector('option[value=""]') || this._placeholderOption()
        const required = visible && !!flags.requiredState

        placeholder.disabled = required
        select.replaceChildren(placeholder)

        let matched = false
        if (visible) {
            states.forEach((state) => {
                const option = document.createElement('option')
                option.value = state.value
                option.textContent = state.label
                if (state.value === selected) {
                    option.selected = true
                    matched = true
                }
                select.append(option)
            })
        }
        placeholder.selected = !matched

        setRequired(select, required)
        this._setHostHidden(select, !visible)
    }

    /**
     * @returns {HTMLOptionElement}
     */
    _placeholderOption() {
        const option = document.createElement('option')
        option.value = ''
        option.textContent = ''

        return option
    }

    /**
     * Form:Select root is the control's parent (label, select, feedback).
     *
     * @param {HTMLElement} field
     * @param {boolean} hidden
     */
    _setHostHidden(field, hidden) {
        const host = field.parentElement
        if (!host) {
            return
        }
        host.hidden = hidden
        host.inert = hidden
        setFieldEnabled(field, !hidden)
        this._setCountrySpan(hidden)
    }

    /**
     * @param {boolean} stateHidden
     */
    _setCountrySpan(stateHidden) {
        const countryHost = this._select?.parentElement
        if (!countryHost) {
            return
        }
        countryHost.classList.toggle('g-col-md-6', stateHidden)
        countryHost.classList.toggle('g-col-md-3', !stateHidden)
    }
}
