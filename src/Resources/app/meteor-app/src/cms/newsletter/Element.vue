<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import { prefersDarkText } from './types';
import { useNewsletter } from './useNewsletter';

const { config, isLoading, imageUrl } = useNewsletter();
const backgroundColor = computed(() => imageUrl.value ? '' : config.value.backgroundColor.value);
const excerpt = computed(() => {
    const template = document.createElement('template');
    template.innerHTML = config.value.text.value;
    template.content.querySelectorAll('script, style').forEach((node) => node.remove());
    template.content.querySelectorAll('br, p, li').forEach((node) => node.after(' '));

    return template.content.textContent?.trim();
});
const hasIntro = computed(() => Boolean(config.value.title.value.trim() || excerpt.value));
</script>

<template>
    <div v-if="isLoading" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>

    <div v-else class="wf-row wf-newsletter">
        <div v-if="imageUrl" class="wf-newsletter__background wf-newsletter__photo" aria-hidden="true">
            <img :src="imageUrl" alt="" class="wf-newsletter__image" />
        </div>
        <svg v-else-if="backgroundColor" class="wf-newsletter__background" aria-hidden="true">
            <rect width="100%" height="100%" :fill="backgroundColor" />
        </svg>
        <div
            v-if="hasIntro"
            class="wf-stack wf-newsletter__content"
            :class="{ 'wf-newsletter__content--dark': backgroundColor && prefersDarkText(backgroundColor) }"
        >
            <h2 v-if="config.title.value.trim()" class="wf-newsletter__title">{{ config.title.value }}</h2>
            <span v-if="excerpt" class="wf-newsletter__text">{{ excerpt }}</span>
        </div>
        <div class="wf-row wf-surface wf-newsletter__form" :class="{ 'wf-newsletter__form--standalone': !hasIntro }">
            <span class="wf-surface wf-newsletter__email">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.email') }}</span>
            <span class="wf-surface wf-newsletter__submit">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.submit') }}</span>
        </div>
    </div>
</template>

<style scoped>
.wf-newsletter {
    --wf-row-gap: var(--wf-newsletter-gap, var(--scale-size-16));
    position: relative;
    isolation: isolate;
    overflow: hidden;
    flex-wrap: wrap;
    justify-content: center;
    padding: var(--wf-newsletter-padding, var(--scale-size-24));
    border-radius: var(--wf-newsletter-radius, var(--border-radius-l));
    background-color: var(--wf-newsletter-bg, var(--color-interaction-primary-hover));
}

.wf-newsletter__background,
.wf-newsletter__photo::after {
    position: absolute;
    inset: var(--wf-newsletter-background-inset, var(--scale-size-0));
}

.wf-newsletter__background {
    z-index: -1;
}

.wf-newsletter__background,
.wf-newsletter__image {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.wf-newsletter__photo::after {
    content: '';
    background: var(--wf-newsletter-scrim, linear-gradient(110deg,
        color-mix(in srgb, var(--color-static-black) 74%, transparent),
        color-mix(in srgb, var(--color-static-black) 60%, transparent)));
}

.wf-newsletter__content,
.wf-newsletter__form {
    flex: 1 1 var(--wf-newsletter-column-basis, var(--scale-size-256));
    min-width: var(--wf-newsletter-column-min-width, var(--scale-size-0));
    overflow-wrap: anywhere;
}

.wf-newsletter__content {
    --wf-stack-gap: var(--wf-newsletter-content-gap, var(--scale-size-12));
    color: var(--wf-newsletter-content-color, var(--color-static-white));
}

.wf-newsletter__content--dark {
    --wf-newsletter-content-color: var(--color-static-black);
}

.wf-newsletter__title {
    margin: var(--wf-newsletter-title-margin, var(--scale-size-0));
    font-size: var(--wf-newsletter-title-font-size, var(--font-size-l));
    font-weight: var(--wf-newsletter-title-font-weight, var(--font-weight-semibold));
}

.wf-newsletter__text {
    display: -webkit-box;
    -webkit-line-clamp: var(--wf-newsletter-text-lines, 3);
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.wf-newsletter__form {
    --wf-row-gap: var(--wf-newsletter-form-gap, var(--scale-size-8));
    flex-wrap: wrap;
    padding: var(--wf-newsletter-form-padding, var(--scale-size-16));
    box-shadow: var(--wf-newsletter-form-shadow, 0 var(--scale-size-4) var(--scale-size-16) var(--color-elevation-shadow-default));
}

.wf-newsletter__form--standalone {
    max-width: var(--wf-newsletter-form-max-width, calc(2 * var(--scale-size-256) + var(--scale-size-48)));
}

.wf-newsletter__email,
.wf-newsletter__submit {
    padding: var(--wf-newsletter-field-padding, var(--scale-size-8));
}

.wf-newsletter__email {
    flex: 1;
    color: var(--wf-newsletter-email-color, var(--color-text-secondary-default));
}

.wf-newsletter__submit {
    --wf-surface-bg: var(--wf-newsletter-submit-bg, var(--color-interaction-primary-hover));
    color: var(--wf-newsletter-submit-color, var(--color-static-white));
}
</style>
