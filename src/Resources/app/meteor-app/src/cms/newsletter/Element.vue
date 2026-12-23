<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import { getPanelBackground } from './types';
import { useNewsletter } from './useNewsletter';

const { config, isLoading, imageUrl } = useNewsletter();
const panel = computed(() => getPanelBackground(imageUrl.value, config.value.backgroundColor.value));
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

    <div v-else class="wf-row wf-surface wf-newsletter">
        <div v-if="hasIntro" class="wf-stack wf-newsletter__intro">
            <h2 v-if="config.title.value.trim()" class="wf-newsletter__title">{{ config.title.value }}</h2>
            <span v-if="excerpt" class="wf-newsletter__text">{{ excerpt }}</span>
        </div>
        <div class="wf-stack wf-newsletter__panel" :class="{ 'wf-newsletter__panel--light': panel.darkText }">
            <div v-if="panel.imageUrl" class="wf-newsletter__background wf-newsletter__photo" aria-hidden="true">
                <img :src="panel.imageUrl" alt="" class="wf-newsletter__image" />
            </div>
            <svg v-else-if="panel.backgroundColor" class="wf-newsletter__background" aria-hidden="true">
                <rect width="100%" height="100%" :fill="panel.backgroundColor" />
            </svg>
            <div class="wf-stack wf-newsletter__form" :class="{ 'wf-newsletter__form--standalone': !hasIntro }">
                <span>{{ t('viewsTheme.sw-cms.elements.newsletter.preview.email') }}</span>
                <div class="wf-row wf-newsletter__controls">
                    <span class="wf-surface wf-newsletter__email"></span>
                    <span class="wf-surface wf-newsletter__submit">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.submit') }}</span>
                </div>
                <span class="wf-newsletter__privacy">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.privacy') }}</span>
            </div>
        </div>
    </div>
</template>

<style scoped>
.wf-newsletter {
    --wf-row-gap: var(--wf-newsletter-gap, var(--scale-size-0));
    --wf-surface-bg: var(--wf-newsletter-bg, var(--color-background-tertiary-default));
    --wf-surface-border-radius: var(--wf-newsletter-radius, var(--border-radius-l));
    overflow: hidden;
    flex-wrap: wrap;
    align-items: stretch;
}

.wf-newsletter__intro,
.wf-newsletter__panel {
    --wf-stack-gap: var(--wf-newsletter-column-gap, var(--scale-size-12));
    flex: 1 1 var(--wf-newsletter-column-basis, var(--scale-size-256));
    min-width: var(--wf-newsletter-column-min-width, var(--scale-size-0));
    justify-content: center;
    padding: var(--wf-newsletter-column-padding, var(--scale-size-24));
    overflow-wrap: anywhere;
}

.wf-newsletter__panel {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    background-color: var(--wf-newsletter-panel-bg, var(--color-interaction-primary-hover));
    color: var(--wf-newsletter-panel-color, var(--color-static-white));
}

.wf-newsletter__panel--light {
    --wf-newsletter-panel-color: var(--color-static-black);
    --wf-newsletter-submit-color: var(--color-static-white);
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
    background: var(--wf-newsletter-scrim, linear-gradient(135deg,
        color-mix(in srgb, var(--color-static-black) 68%, transparent),
        color-mix(in srgb, var(--color-static-black) 60%, transparent)));
}

.wf-newsletter__title {
    margin: var(--wf-newsletter-title-margin, var(--scale-size-0));
    font-size: var(--wf-newsletter-title-font-size, var(--font-size-l));
    font-weight: var(--wf-newsletter-title-font-weight, var(--font-weight-semibold));
}

.wf-newsletter__text {
    color: var(--wf-newsletter-text-color, var(--color-text-secondary-default));
    display: -webkit-box;
    -webkit-line-clamp: var(--wf-newsletter-text-lines, 3);
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.wf-newsletter__form {
    --wf-stack-gap: var(--wf-newsletter-form-gap, var(--scale-size-8));
}

.wf-newsletter__form--standalone {
    width: 100%;
    max-width: var(--wf-newsletter-form-max-width, calc(2 * var(--scale-size-256) + var(--scale-size-48)));
    margin-inline: auto;
}

.wf-newsletter__controls {
    --wf-row-gap: var(--wf-newsletter-controls-gap, var(--scale-size-0));
    --wf-surface-border-radius: var(--wf-newsletter-field-radius, var(--scale-size-0));
    align-items: stretch;
    overflow: hidden;
    border-radius: var(--wf-newsletter-controls-radius, var(--border-radius-s));
}

.wf-newsletter__email {
    --wf-surface-bg: var(--wf-newsletter-email-bg, var(--color-static-white));
    flex: 1;
}

.wf-newsletter__submit {
    --wf-surface-bg: var(--wf-newsletter-submit-bg, var(--wf-newsletter-panel-color, var(--color-static-white)));
    --wf-surface-border-color: var(--wf-surface-bg);
    color: var(--wf-newsletter-submit-color, var(--color-static-black));
    padding: var(--wf-newsletter-submit-padding, var(--scale-size-8));
}

.wf-newsletter__privacy {
    font-size: var(--wf-newsletter-privacy-font-size, var(--font-size-xs));
}
</style>
