import AjaxForm from '@views-theme/modules/shared/ajax-form.js'

/**
 * @extends {AjaxForm}
 */
export default class CmsForm extends AjaxForm {
    init() {
        super.init()
        this.option = this.form.elements.namedItem('option')
        if (this.option) {
            this.button = this.form.querySelector('button[type="submit"]')
            this.subscribeLabel = this.button.title
            this._syncOption = this._syncOption.bind(this)
            this.option.addEventListener('change', this._syncOption)
            this._syncOption()
        }
    }

    destroy() {
        this.option?.removeEventListener('change', this._syncOption)
        super.destroy()
    }

    _syncOption() {
        const unsubscribe = this.option.value === 'unsubscribe'
        const personal = this.form.elements.namedItem('firstName').closest('fieldset')
        personal.hidden = unsubscribe
        personal.disabled = unsubscribe
        const label = unsubscribe ? this.options.unsubscribeLabel : this.subscribeLabel
        this.button.title = label
        this.button.querySelector('span').textContent = label
    }

    /**
     * @param {Array<{ type: string, alert: string }>|null} items
     */
    _handleResponse(items) {
        if (Array.isArray(items) && !items.length) {
            window.location.reload()
            return
        }

        if (!Array.isArray(items)) {
            items = [{ type: 'danger', alert: this.options.errorMessage }]
        }

        const confirmation = super._handleResponse(items)
        if (confirmation) {
            this.el.replaceWith(confirmation)
        }
        const target = confirmation || this.el
        target.scrollIntoView({ behavior: 'smooth', block: 'end' })
    }
}
