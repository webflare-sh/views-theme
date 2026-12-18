import { setBodyLock } from '@views-theme/modules/body-lock.js'
import { attach, commit, detach, getSnapshot } from '@views-theme/modules/configurator/store.js'
import { abortRequest, beginRequest, fetchJson, fetchText, urlWithParams } from '@views-theme/modules/shared/http.js'

const FOCUS_KEY = 'variant-switch'

/**
 * @extends {ShopwareComponent}
 */
export default class ProductConfigurator extends ShopwareComponent {
    static options = {
        configuratorId: null,
        switchUrl: null,
        selected: {},
        elementId: null,
        replaceEvent: 'ViewsTheme:Cms:BuyBox:Replace',
    }

    init() {
        this._id = this.options.configuratorId || null
        this._fetch = { controller: null, seq: 0 }
        this._lockOwner = Symbol('configurator-body-lock')
        /** @type {Element|null} */
        this._loaderEl = null
        this._onSubmit = (event) => {
            event.preventDefault()
        }

        if (!this._id) {
            return
        }

        this.el.addEventListener('submit', this._onSubmit)
        attach(this._id, this)
        commit(this._id, {
            options: this._optionMap(this.options.selected),
            busy: false,
            switched: null,
            focusId: null,
        })
        this.el.setAttribute('aria-busy', 'false')
        window.focusHandler?.resumeFocusStatePersistent?.(FOCUS_KEY)
    }

    destroy() {
        this.el.removeEventListener('submit', this._onSubmit)
        abortRequest(this._fetch)
        this._removeLoader()
        if (this._id) {
            detach(this._id, this)
        }
    }

    switch() {
        if (!this._id || !this.options.switchUrl) {
            return
        }

        const snapshot = getSnapshot(this._id)
        if (snapshot.busy || !snapshot.switched) {
            return
        }

        commit(this._id, { busy: true })
        this.el.setAttribute('aria-busy', 'true')

        /** @type {Record<string, string>} */
        const params = {
            switched: snapshot.switched,
            options: JSON.stringify(snapshot.options || {}),
        }

        if (this.options.elementId) {
            void this._switchBuyBox(snapshot.focusId, { ...params, elementId: this.options.elementId })
            return
        }

        void this._switchPage(snapshot.focusId, params)
    }

    /**
     * CMS buy box: load the variant buy box and let the owning `Cms:BuyBox` replace itself.
     *
     * @param {string|null} focusId
     * @param {Record<string, string>} params
     */
    async _switchBuyBox(focusId, params) {
        const request = beginRequest(this._fetch)
        this._showLoader()

        try {
            const html = await fetchText(urlWithParams(this.options.switchUrl, params), { signal: request.signal })
            if (!request.isCurrent()) {
                return
            }

            window.Shopware.emit(this.options.replaceEvent, {
                elementId: this.options.elementId,
                html,
                focusId,
            })
        } catch {
            // Clear the wait state below.
        }

        if (!request.isCurrent()) {
            return
        }

        if (this.el?.isConnected) {
            this._fail()
        } else {
            this._removeLoader()
        }
    }

    /**
     * @param {string|null} focusId
     * @param {Record<string, string>} params
     */
    async _switchPage(focusId, params) {
        if (focusId && window.focusHandler?.saveFocusStatePersistent) {
            window.focusHandler.saveFocusStatePersistent(FOCUS_KEY, `[id="${focusId}"]`)
        }

        const request = beginRequest(this._fetch)
        this._showLoader()

        try {
            const data = await fetchJson(urlWithParams(this.options.switchUrl, params), { signal: request.signal })
            if (!request.isCurrent()) {
                return
            }

            const url = data && typeof data === 'object' ? /** @type {{ url?: unknown }} */ (data).url : null
            if (typeof url === 'string' && url !== '') {
                window.location.replace(url)
                return
            }
        } catch {
            // Clear the wait state below.
        }

        if (request.isCurrent()) {
            this._fail()
        }
    }

    _fail() {
        if (this._id) {
            commit(this._id, { busy: false })
        }
        if (this.el?.isConnected) {
            this.el.setAttribute('aria-busy', 'false')
        }
        this._removeLoader()
    }

    _showLoader() {
        if (this._loaderEl) {
            return
        }

        const source = this.el.querySelector(':scope > template')?.content.firstElementChild
        if (!source) {
            return
        }

        this._loaderEl = document.importNode(source, true)
        document.body.appendChild(this._loaderEl)
        setBodyLock('overflow-hidden', this._lockOwner, true)
    }

    _removeLoader() {
        if (!this._loaderEl) {
            return
        }

        this._loaderEl.remove()
        this._loaderEl = null
        setBodyLock('overflow-hidden', this._lockOwner, false)
    }

    /**
     * PHP encodes an empty map as an array. A populated map arrives as an object.
     *
     * @param {unknown} value
     * @returns {Record<string, string>}
     */
    _optionMap(value) {
        if (!value || typeof value !== 'object' || Array.isArray(value)) {
            return {}
        }

        /** @type {Record<string, string>} */
        const options = {}
        Object.entries(value).forEach(([groupId, optionId]) => {
            if (typeof optionId === 'string' && optionId !== '') {
                options[groupId] = optionId
            }
        })

        return options
    }
}
