import {
    nearestIndex,
    pageTarget,
    scrollEdges,
} from '@views-theme/modules/shared/scroll.js'

/** Fallback release of the programmatic gate when `scrollend` never fires. */
const PROGRAMMATIC_TIMEOUT = 450

/** Settle delay after the last `scroll` (browsers without `scrollend`). */
const SETTLE_DELAY = 80

/** Debounce for re-pinning the current item after a track resize. */
const RESIZE_DELAY = 50

/**
 * @extends {ShopwareComponent}
 */
export default class Carousel extends ShopwareComponent {
    static options = {
        rewind: false,
        dotComponent: 'ViewsTheme:Carousel:Dot',
        autoplayComponent: 'ViewsTheme:Carousel:Autoplay',
        autoSlide: false,
        autoplayTimeout: 5000,
        speed: null,
        mouseDrag: false,
        keyboard: false,
        autoHeight: false,
        carouselComponent: 'ViewsTheme:Carousel',
        itemComponent: 'ViewsTheme:Carousel:Item',
        controlComponent: 'ViewsTheme:Carousel:Control',
        changeEvent: 'ViewsTheme:Carousel:Change',
    }

    init() {
        this._frame = 0
        this._index = 0
        this._width = 0
        this._programmatic = false
        this._releaseFrame = 0
        this._programmaticTimer = 0
        this._settleTimer = 0
        this._resizeTimer = 0
        this._resizeObserver = null
        this._hasScrollEnd = 'onscrollend' in window
        this._onScroll = this._onScroll.bind(this)
        this._onScrollEnd = this._onScrollEnd.bind(this)
        this._onResize = this._onResize.bind(this)
        this._sync = this._sync.bind(this)

        this._firstItem = this._items()[0]
        this._trackEl = this._firstItem?.parentElement || null
        if (!this._trackEl) {
            this.el.dataset.overflow = 'false'
            return
        }

        // Width at mount: the observer's first callback must not re-pin (0 while hidden, so showing re-pins)
        this._width = this._trackEl.clientWidth
        this._itemWidth = this._firstItem.offsetWidth

        this._events = new AbortController()
        const { signal } = this._events
        const passive = { signal, passive: true }
        this._trackEl.addEventListener('scroll', this._onScroll, passive)
        this._trackEl.addEventListener('scrollend', this._onScrollEnd, passive)
        this._resizeObserver = new ResizeObserver(this._onResize)
        this._resizeObserver.observe(this._trackEl)
        this._resizeObserver.observe(this._firstItem)

        this._status = this.el.querySelector(':scope > [role="status"]')
        this._dots = this._own(this.options.dotComponent)
        this._dots.forEach((dot, index) => {
            dot.addEventListener('click', () => this._select(index), { signal })
        })
        this._motion = window.matchMedia('(prefers-reduced-motion: reduce)')
        this._syncIndex()
        this._sync()
        if (this.options.keyboard && this._trackEl.tabIndex >= 0) {
            this._trackEl.addEventListener(
                'keydown',
                this._onKeydown.bind(this),
                { signal },
            )
        }
        if (this.options.mouseDrag) {
            this._enableDrag(signal)
        }
        if (this.options.autoSlide && this._items().length > 1) {
            this._enableAutoplay(signal)
        }
        if (this.options.speed != null) {
            for (const event of ['pointerdown', 'wheel']) {
                this._trackEl.addEventListener(
                    event,
                    () => this._stopAnimation(),
                    { signal, passive: true },
                )
            }
        }
    }

    destroy() {
        this._events?.abort()
        this._visibility?.disconnect()
        clearTimeout(this._autoplayTimer)
        this._stopAnimation()
        cancelAnimationFrame(this._frame)
        cancelAnimationFrame(this._releaseFrame)
        clearTimeout(this._programmaticTimer)
        clearTimeout(this._settleTimer)
        clearTimeout(this._resizeTimer)
        this._resizeObserver?.disconnect()
        this._resizeObserver = null

        this._trackEl = null
        this._firstItem = null
    }

    prev() {
        this._page('prev')
    }

    next() {
        this._page('next')
    }

    /**
     * Scroll item N to the track start (clamped to the scroll end). Sets the
     * current index without emitting `changeEvent`.
     *
     * @param {number} index 0-based item index
     * @param {{ behavior?: 'smooth'|'instant' }} [options] `instant` jumps (resize re-pin)
     */
    goTo(index, { behavior = 'smooth' } = {}) {
        const i = Number(index)
        const track = this._trackEl
        if (!track || !this._items()[i]) {
            return
        }

        this._index = i
        this._syncIndex()

        // Hidden (display: none ancestor): the resize re-pin scrolls once shown
        if (!track.clientWidth) {
            return
        }

        // Pinned at this width: the resize observer re-pins only when it changes
        this._width = track.clientWidth
        this._itemWidth = this._firstItem.offsetWidth

        const { max } = scrollEdges(track)
        const target = Math.min(max, this._itemEdges()[i].start)
        const scrollBehavior =
            behavior === 'instant' ? 'instant' : this._behavior()

        this._programmatic = true
        this._scrollTo(target, scrollBehavior)
        this._releaseProgrammatic(scrollBehavior)
    }

    /**
     * @returns {number} Current 0-based item index (last `goTo` or settled user scroll)
     */
    getIndex() {
        return this._index
    }

    /**
     * @param {'prev'|'next'} direction
     */
    _page(direction) {
        const track = this._trackEl
        if (!track) {
            return
        }

        const edges = scrollEdges(track)
        // A complete page starts one gap beyond the viewport in either direction.
        const style = getComputedStyle(track)
        const gap = style.getPropertyValue('--vi-carousel-slides')
            ? parseFloat(style.columnGap) || 0
            : 0
        const target = pageTarget({
            x: edges.x,
            max: edges.max,
            viewport: track.clientWidth + gap,
            items: this._itemEdges(),
            direction,
            rewind: this._rewind(),
        })

        if (target === null) {
            return
        }

        this._scrollTo(target, this._behavior())
    }

    /** @param {KeyboardEvent} event */
    _onKeydown(event) {
        const { target, key, altKey, metaKey, ctrlKey } = event
        if (target !== this._trackEl || altKey || metaKey || ctrlKey) {
            return
        }

        if (key === 'Home') {
            this._select(0)
        } else if (key === 'End') {
            this._select(this._items().length - 1)
        } else if (key === 'ArrowLeft' || key === 'ArrowRight') {
            const previous = (key === 'ArrowLeft') !== this._isRtl()
            this._page(previous ? 'prev' : 'next')
        } else {
            return
        }
        event.preventDefault()
    }

    /** @param {number} index */
    _select(index) {
        const previous = this._index
        this.goTo(index)
        if (previous !== this._index) {
            window.Shopware.emit(this.options.changeEvent, {
                el: this.el,
                index,
            })
        }
    }

    _syncIndex() {
        this._dots.forEach((dot, index) => {
            dot.setAttribute('aria-current', String(index === this._index))
        })
        if (this.options.autoHeight) {
            this._items().forEach((item, index) => {
                item.toggleAttribute('data-inactive', index !== this._index)
            })
        }
        if (this._status) {
            this._status.textContent =
                this._items()[this._index]?.getAttribute('aria-label') || ''
        }
    }

    /** @param {AbortSignal} signal */
    _enableAutoplay(signal) {
        const update = () => this._schedule()
        this._userPaused = false
        this._autoplayControl = this._own(this.options.autoplayComponent)[0]
        if (this._autoplayControl) {
            this._autoplayLabels = this._controlOptions(this._autoplayControl)
            this._autoplayControl.addEventListener(
                'click',
                () => {
                    if (this._autoplayControl.disabled) return
                    this._userPaused = !this._userPaused
                    if (this._userPaused) {
                        // Settle both native smooth scrolling and timed transitions.
                        this.goTo(this._index, { behavior: 'instant' })
                    }
                    update()
                },
                { signal },
            )
        }
        this._visibility = new IntersectionObserver(([entry]) => {
            this._visible = entry.isIntersecting
            update()
        })
        this._visibility.observe(this.el)
        document.addEventListener('visibilitychange', update, { signal })
        this._motion.addEventListener('change', update, { signal })
        for (const event of [
            'mouseenter',
            'mouseleave',
            'focusin',
            'wheel',
            'keydown',
        ]) {
            this.el.addEventListener(event, update, { signal, passive: true })
        }
        this.el.addEventListener('focusout', () => queueMicrotask(update), {
            signal,
        })
        this.el.addEventListener(
            'pointerdown',
            () => {
                this._pressed = true
                update()
            },
            { signal },
        )
        for (const event of ['pointerup', 'pointercancel']) {
            window.addEventListener(
                event,
                () => {
                    if (!this._pressed) return
                    this._pressed = false
                    update()
                },
                { signal },
            )
        }
        update()
    }

    _schedule() {
        clearTimeout(this._autoplayTimer)
        if (this._events.signal.aborted) return
        const disabled =
            this._motion.matches || this.el.dataset.overflow !== 'true'
        const suspended = !this._visible || document.hidden || disabled
        const paused =
            this._userPaused ||
            suspended ||
            this._pressed ||
            this.el.matches(':hover, :focus-within')
        if (suspended && this._animation) {
            this._stopAnimation()
            this.goTo(this._index, { behavior: 'instant' })
        }
        this._syncAutoplayControl(disabled)
        this._status?.setAttribute('aria-live', paused ? 'polite' : 'off')
        if (paused) return

        const interval = Number(this.options.autoplayTimeout)
        this._autoplayTimer = setTimeout(
            () => {
                if (!this._animation) this.next()
                this._schedule()
            },
            interval > 0 ? interval : Carousel.options.autoplayTimeout,
        )
    }

    /** @param {boolean} disabled */
    _syncAutoplayControl(disabled) {
        const button = this._autoplayControl
        if (!button) return

        button.hidden = disabled
        button.disabled = disabled
        button.toggleAttribute('data-paused', this._userPaused)
        const { playLabel, pauseLabel } = this._autoplayLabels
        const label = this._userPaused ? playLabel : pauseLabel
        if (label) {
            button.setAttribute('aria-label', label)
            button.setAttribute('title', label)
        }
    }

    /** @param {AbortSignal} signal */
    _enableDrag(signal) {
        const track = this._trackEl
        let drag
        let moved = false
        track.addEventListener('dragstart', (event) => event.preventDefault(), {
            signal,
        })
        track.addEventListener(
            'pointerdown',
            (event) => {
                moved = false
                if (event.pointerType !== 'mouse' || event.button !== 0) return
                drag = {
                    id: event.pointerId,
                    x: event.clientX,
                    left: track.scrollLeft,
                }
            },
            { signal },
        )
        track.addEventListener(
            'pointermove',
            (event) => {
                if (drag?.id !== event.pointerId || !(event.buttons & 1)) return
                const delta = drag.x - event.clientX
                if (!moved && Math.abs(delta) < 5) return
                if (!moved) {
                    track.setPointerCapture(drag.id)
                    track.toggleAttribute('data-moving', true)
                    this._dragging = true
                    moved = true
                }
                track.scrollTo({ left: drag.left + delta, behavior: 'instant' })
            },
            { signal },
        )
        const end = (event) => {
            if (drag?.id !== event.pointerId) return
            drag = null
            if (!moved) return
            this._dragging = false
            track.removeAttribute('data-moving')
            this._select(nearestIndex(this._itemEdges(), scrollEdges(track).x))
        }
        window.addEventListener('pointerup', end, { signal })
        window.addEventListener('pointercancel', end, { signal })
        track.addEventListener(
            'click',
            (event) => {
                if (moved && event.detail) event.preventDefault()
            },
            { capture: true, signal },
        )
    }

    _stopAnimation() {
        cancelAnimationFrame(this._animation)
        this._animation = 0
        this._trackEl?.removeAttribute('data-moving')
    }

    /**
     * @param {number} target
     * @param {ScrollBehavior} behavior
     */
    _scrollTo(target, behavior) {
        this._stopAnimation()
        const track = this._trackEl
        const left = this._isRtl() ? -target : target
        const duration = Number(this.options.speed)
        if (behavior !== 'smooth' || !(duration > 0)) {
            track.scrollTo({
                left,
                behavior:
                    this.options.speed != null && duration === 0
                        ? 'instant'
                        : behavior,
            })
            return
        }

        // Native smooth scrolling has no duration option. Snap only at the destination.
        track.toggleAttribute('data-moving', true)
        const start = performance.now()
        const from = track.scrollLeft
        const step = (now) => {
            const progress = Math.min(1, Math.max(0, (now - start) / duration))
            const eased = 1 - (1 - progress) ** 3
            track.scrollTo({
                left: from + (left - from) * eased,
                behavior: 'instant',
            })
            if (progress < 1 && !this._motion.matches) {
                this._animation = requestAnimationFrame(step)
                return
            }
            this._stopAnimation()
            track.scrollTo({ left, behavior: 'instant' })
            this._onScrollEnd()
        }
        this._animation = requestAnimationFrame(step)
    }

    /**
     * Logical item edges: distance from the track's inline start at scroll 0.
     * Layout offsets (the track is `position-relative`, so it is the items'
     * offsetParent) do not depend on the current scroll position or on
     * transforms, so they stay right while a smooth scroll is in flight.
     *
     * @returns {{ start: number, end: number }[]}
     */
    _itemEdges() {
        const track = this._trackEl
        const rtl = this._isRtl()

        return this._items().map((item) => {
            const width = item.offsetWidth
            const start = rtl
                ? track.clientWidth - item.offsetLeft - width
                : item.offsetLeft

            return { start, end: start + width }
        })
    }

    /**
     * Gate `_settle` while a `goTo` scroll runs, so its intermediate positions
     * never change the index. `scrollend` releases it early, so a user swipe
     * that interrupts a smooth scroll still settles; the timeout is a fallback.
     *
     * @param {ScrollBehavior} behavior
     */
    _releaseProgrammatic(behavior) {
        clearTimeout(this._programmaticTimer)
        cancelAnimationFrame(this._releaseFrame)

        if (behavior === 'smooth') {
            this._programmaticTimer = setTimeout(() => {
                this._programmatic = false
            }, PROGRAMMATIC_TIMEOUT)
            return
        }

        // auto / instant: release after the scroll has been laid out
        this._releaseFrame = requestAnimationFrame(() => {
            this._releaseFrame = requestAnimationFrame(() => {
                this._programmatic = false
            })
        })
    }

    _onScroll() {
        cancelAnimationFrame(this._frame)
        this._frame = requestAnimationFrame(this._sync)

        if (!this._hasScrollEnd) {
            clearTimeout(this._settleTimer)
            this._settleTimer = setTimeout(() => this._settle(), SETTLE_DELAY)
        }
    }

    _onScrollEnd() {
        if (this._animation || this._dragging) return
        clearTimeout(this._settleTimer)
        clearTimeout(this._programmaticTimer)
        cancelAnimationFrame(this._releaseFrame)
        this._programmatic = false
        this._sync()
        this._settle()
    }

    _onResize() {
        this._sync()

        const width = this._trackEl?.clientWidth || 0
        const itemWidth = this._firstItem?.offsetWidth
        if (
            !width ||
            (width === this._width && itemWidth === this._itemWidth)
        ) {
            return
        }

        this._width = width
        this._itemWidth = itemWidth
        clearTimeout(this._resizeTimer)
        this._resizeTimer = setTimeout(() => {
            this.goTo(this._index, { behavior: 'instant' })
        }, RESIZE_DELAY)
    }

    _settle() {
        const track = this._trackEl
        if (
            this._dragging ||
            this._animation ||
            this._programmatic ||
            !track ||
            !track.clientWidth
        ) {
            return
        }

        const { x, max, atEnd } = scrollEdges(track)
        const items = this._itemEdges()
        // Several dots can target the same clamped position on the last page.
        if (atEnd && items[this._index]?.start >= max) {
            return
        }
        const index = nearestIndex(items, x)
        if (index < 0 || index === this._index) {
            return
        }

        this._index = index
        this._syncIndex()
        window.Shopware.emit(this.options.changeEvent, { el: this.el, index })
    }

    _sync() {
        const track = this._trackEl
        if (!track) {
            return
        }

        // Hidden (display: none ancestor): keep the last state until it is shown
        if (!track.clientWidth) {
            return
        }

        const { overflow, atStart, atEnd } = scrollEdges(track)
        const rewind = this._rewind() && overflow

        if (this.el.dataset.overflow !== String(overflow)) {
            this.el.dataset.overflow = String(overflow)
            if (this._visibility) this._schedule()
        }

        for (const control of this._controls()) {
            const isPrev = this._controlOptions(control).direction === 'prev'
            const disabled = !rewind && (isPrev ? atStart : atEnd)

            control.disabled = disabled
            control.setAttribute('aria-disabled', disabled ? 'true' : 'false')
        }
    }

    /**
     * @returns {ScrollBehavior}
     */
    _behavior() {
        return this._motion.matches ? 'auto' : 'smooth'
    }

    /**
     * @returns {boolean}
     */
    _isRtl() {
        return getComputedStyle(this._trackEl).direction === 'rtl'
    }

    /**
     * @returns {boolean}
     */
    _rewind() {
        return (
            this.options.autoSlide ||
            this.options.rewind === true ||
            this.options.rewind === 'true'
        )
    }

    /**
     * @param {HTMLElement} control
     * @returns {{ direction?: string, pauseLabel?: string, playLabel?: string }}
     */
    _controlOptions(control) {
        try {
            const options = control.getAttribute('data-component-options')
            return JSON.parse(options || '{}') ?? {}
        } catch {
            return {}
        }
    }

    /**
     * @returns {HTMLElement[]}
     */
    _items() {
        return this._own(this.options.itemComponent)
    }

    /**
     * @returns {HTMLButtonElement[]}
     */
    _controls() {
        return this._own(this.options.controlComponent)
    }

    /**
     * Descendants of this carousel only — nested carousels own their parts.
     *
     * @param {string} name
     * @returns {HTMLElement[]}
     */
    _own(name) {
        return Array.from(
            this.el.querySelectorAll(`[data-component="${name}"]`),
        ).filter(
            (el) =>
                el.closest(
                    `[data-component="${this.options.carouselComponent}"]`,
                ) === this.el,
        )
    }
}
