/**
 * @module @views-theme/modules/shared/quantity
 */

/**
 * Zero skips a row. Only positive quantities follow the purchase steps,
 * starting at the purchase minimum.
 *
 * @param {HTMLInputElement} input
 * @param {-1|0|1} [direction]
 * @returns {number}
 */
export function optionalQuantity(input, direction = 0) {
    const step = Number(input.dataset.purchaseSteps) || Number(input.step) || 1
    const min = Number(input.dataset.minPurchase) || step
    const value = Number(input.value) || 0
    if (value <= 0) {
        return direction > 0 ? min : 0
    }

    const steps = Math.max(0, Math.floor((value - min) / step)) + direction
    return steps < 0 ? 0 : Math.min(Number(input.max), min + steps * step)
}
