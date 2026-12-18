import { focusDialog, restoreDialogFocus, saveDialogFocus } from '@views-theme/modules/shared/drawer-focus.js'
import { eventEl, getInstanceByElement } from '@views-theme/modules/shared/component.js'

/**
 * @extends {ShopwareComponent}
 */
export default class ModalOpen extends ShopwareComponent {
    static options = {
        modalComponentName: 'ViewsTheme:Modal',
        modalId: null,
        closeEvent: 'ViewsTheme:Modal:Close',
    }

    init() {
        this._openedModal = null
        this._onClose = this._onClose.bind(this)
        window.Shopware.on(this.options.closeEvent, this._onClose)
        this._onClick = this._onClick.bind(this)
        this.el.addEventListener('click', this._onClick)
    }

    destroy() {
        window.Shopware.off(this.options.closeEvent, this._onClose)
        this.el.removeEventListener('click', this._onClick)
    }

    /**
     * @param {MouseEvent} event
     */
    _onClick(event) {
        event.preventDefault()
        const modalEl = this._modalEl()
        if (!modalEl) {
            return
        }

        const modal = getInstanceByElement(this.options.modalComponentName, modalEl)
        if (!modal || modal.isOpen?.()) {
            return
        }

        this._openedModal = modalEl
        saveDialogFocus(modalEl.id, this.el)
        modal.open()
        focusDialog(modalEl)
    }

    /**
     * @param {unknown} payload
     */
    _onClose(payload) {
        if (!this._openedModal || eventEl(payload) !== this._openedModal) {
            return
        }

        restoreDialogFocus(this._openedModal.id, this.el)
        this._openedModal = null
    }

    /**
     * @returns {Element|null}
     */
    _modalEl() {
        const id = this.options.modalId
        if (id) {
            return document.getElementById(id)
        }

        return (
            this.el.closest(`[data-component="${this.options.modalComponentName}"]`)
            || document.querySelector(`[data-component="${this.options.modalComponentName}"]`)
        )
    }
}
