import { getInstanceByElement } from '@views-theme/modules/lazy-shell.js'
import { checkConfigurationHash, isPreferenceSet, submitConsent } from '@views-theme/modules/cookie/consent.js'

/**
 * @extends {ShopwareComponent}
 */
export default class CookieBar extends ShopwareComponent {
    static options = {
        groupsUrl: null,
        linkHref: null,
        privacyUrl: null,
        actionComponent: 'ViewsTheme:Cookie:Manager:Action',
        managerOpenEvent: 'ViewsTheme:Cookie:Manager:Open',
        managerCloseEvent: 'ViewsTheme:Cookie:Manager:Close',
        managerRequestEvent: 'ViewsTheme:Cookie:Manager:Request',
        requestEvent: 'ViewsTheme:Cookie:Consent:Request',
        /** Core `document.$emitter` event `{ route, cookieName }` (core plugins, apps); namespaced for unsubscribe */
        coreRequestEvent: 'CookieConfiguration/requestConsent.ViewsThemeCookieBar',
    }

    init() {
        this._busy = false
        this._destroyed = false
        this._visible = false
        this._previousPaddingBottom = null
        /** Preference cookie is set, but not for this language / config: the bar must still be answered */
        this._needsConsent = false
        this._onClick = this._onClick.bind(this)
        this._onLinkClick = this._onLinkClick.bind(this)
        this._onManagerOpen = this._onManagerOpen.bind(this)
        this._onManagerClose = this._onManagerClose.bind(this)
        this._onRequest = this._onRequest.bind(this)
        this._onCoreRequest = this._onCoreRequest.bind(this)
        this.openManager = this.openManager.bind(this)
        this.show = this.show.bind(this)
        this.hide = this.hide.bind(this)
        this._syncPadding = this._syncPadding.bind(this)

        // The safe area can change without resizing the card.
        this._resizeObserver = new ResizeObserver(this._syncPadding)
        this._resizeObserver.observe(this.el)
        window.addEventListener('resize', this._syncPadding)

        this.el.addEventListener('click', this._onClick)
        document.addEventListener('click', this._onLinkClick, true)
        document.addEventListener('showCookieBar', this.show)
        document.addEventListener('hideCookieBar', this.hide)
        window.Shopware.on(this.options.managerOpenEvent, this._onManagerOpen)
        window.Shopware.on(this.options.managerCloseEvent, this._onManagerClose)
        window.Shopware.on(this.options.managerRequestEvent, this.openManager)
        window.Shopware.on(this.options.requestEvent, this._onRequest)
        document.$emitter?.subscribe?.(this.options.coreRequestEvent, this._onCoreRequest)

        if (!isPreferenceSet()) {
            this.show()
        }

        void this._verifyConfiguration()
    }

    destroy() {
        this._destroyed = true
        this._resizeObserver?.disconnect()
        window.removeEventListener('resize', this._syncPadding)
        this.el.removeEventListener('click', this._onClick)
        document.removeEventListener('click', this._onLinkClick, true)
        document.removeEventListener('showCookieBar', this.show)
        document.removeEventListener('hideCookieBar', this.hide)
        window.Shopware.off(this.options.managerOpenEvent, this._onManagerOpen)
        window.Shopware.off(this.options.managerCloseEvent, this._onManagerClose)
        window.Shopware.off(this.options.managerRequestEvent, this.openManager)
        window.Shopware.off(this.options.requestEvent, this._onRequest)
        document.$emitter?.unsubscribe?.(this.options.coreRequestEvent)
        this.hide()
    }

    /**
     * @param {Event} [event] `showCookieBar` when opened from a link, form or external hook
     */
    show(event) {
        if (this._destroyed) {
            return
        }

        this._visible = true
        this.el.dataset.visible = 'true'
        this._syncPadding()

        // Core sets autoFocus: false, so a page load must not take the first Tab stop
        // from the skip links. A later showCookieBar still moves focus here.
        if (event?.type === 'showCookieBar' && !this._isPrivacyPage()) {
            window.focusHandler?.setFocus(this.el, { preventScroll: true })
        }
    }

    hide() {
        this._visible = false
        this.el.dataset.visible = 'false'
        this._setPadding(0)
    }

    /**
     * @param {{ consent?: { featureName?: string, cookieName?: string } }} [options]
     */
    openManager(options = {}) {
        const actionEl = this.el.querySelector(`[data-component="${this.options.actionComponent}"]`)
        const action = getInstanceByElement(this.options.actionComponent, actionEl)

        if (!action) {
            console.error('CookieBar: no Cookie:Manager:Action inside the bar')
            return
        }

        void action.open(options)
    }

    async _verifyConfiguration() {
        const outcome = await checkConfigurationHash(this.options.groupsUrl)

        this._needsConsent = outcome === 'language'

        if (outcome) {
            this.show()
        }
    }

    /**
     * @param {MouseEvent} event
     */
    async _onClick(event) {
        const button = event.target.closest?.('button[name="action"]')
        if (!button || this._busy) {
            return
        }

        const mode = { deny: 'required', accept: 'all' }[button.value]
        if (!mode) {
            return
        }

        this._busy = true
        this.el.setAttribute('aria-busy', 'true')

        try {
            if (await submitConsent(this.options.groupsUrl, mode)) {
                this._needsConsent = false
                this.hide()
            }
        } finally {
            this._busy = false
            this.el.removeAttribute('aria-busy')
        }
    }

    /**
     * @param {MouseEvent} event
     */
    _onLinkClick(event) {
        if (
            !this.options.linkHref ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey
        ) {
            return
        }

        const link = event.target.closest?.('a[href]')
        if (link?.getAttribute('href') !== this.options.linkHref) {
            return
        }

        event.preventDefault()
        this.openManager()
    }

    _onManagerOpen() {
        this.hide()
    }

    _onManagerClose() {
        if (!isPreferenceSet()) {
            this.show()
            return
        }

        // Closed without saving keeps the other language's preference cookie: check whether this
        // language got its consent (Save / Accept all store its hash) before hiding for good.
        if (this._needsConsent) {
            void this._verifyConfiguration()
        }
    }

    /**
     * @param {{ featureName?: string, cookieName?: string }} payload
     */
    _onRequest(payload) {
        this.openManager({ consent: payload })
    }

    /**
     * Core contract: `{ route, cookieName }`, `route` = `frontend.cookie.consent.offcanvas?featureName=…`.
     *
     * @param {CustomEvent|{ route?: string, cookieName?: string }} event
     */
    _onCoreRequest(event) {
        const detail = event instanceof CustomEvent ? event.detail : event
        if (!detail?.cookieName) {
            return
        }

        let featureName = null
        try {
            featureName = new URL(detail.route || '', window.location.origin).searchParams.get('featureName')
        } catch {
            // Invalid route: fall back to the default feature below.
        }

        this._onRequest({ featureName: featureName || undefined, cookieName: detail.cookieName })
    }

    /**
     * @returns {boolean}
     */
    _isPrivacyPage() {
        if (!this.options.privacyUrl || this.options.privacyUrl === '#') {
            return false
        }

        const normalize = (url) => url.origin + url.pathname.replace(/\/$/, '').toLowerCase()

        try {
            return normalize(new URL(window.location.href)) === normalize(new URL(this.options.privacyUrl, window.location.origin))
        } catch {
            return false
        }
    }

    _syncPadding() {
        if (!this._visible) {
            return
        }

        const bottom = Number.parseFloat(getComputedStyle(this.el).bottom) || 0
        this._setPadding(this.el.offsetHeight + bottom)
    }

    /**
     * @param {number} height
     */
    _setPadding(height) {
        const { style } = document.body
        if (height > 0) {
            this._previousPaddingBottom ??= style.paddingBottom ?? ''
            style.paddingBottom = `${height}px`
        } else if (this._previousPaddingBottom !== null) {
            style.paddingBottom = this._previousPaddingBottom
            this._previousPaddingBottom = null
        }
    }
}
