<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import { useNewsletter } from './useNewsletter';

const { config, isLoading, imageUrl } = useNewsletter();
const excerpt = computed(() => {
    const template = document.createElement('template');
    template.innerHTML = config.value.text.value;
    template.content.querySelectorAll('script, style').forEach((node) => node.remove());
    template.content.querySelectorAll('br, p, li').forEach((node) => node.after(' '));

    return template.content.textContent?.trim();
});
</script>

<template>
    <div v-if="isLoading" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>

    <div v-else class="wf-row wf-newsletter">
        <div class="wf-stack wf-newsletter__content">
            <h2 v-if="config.title.value.trim()" class="wf-newsletter__title">{{ config.title.value }}</h2>
            <span v-if="excerpt" class="wf-newsletter__text">{{ excerpt }}</span>
            <div class="wf-row wf-newsletter__form">
                <span class="wf-surface wf-newsletter__email">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.email') }}</span>
                <span class="wf-surface wf-newsletter__submit">{{ t('viewsTheme.sw-cms.elements.newsletter.preview.submit') }}</span>
            </div>
        </div>
        <img
            v-if="imageUrl"
            :src="imageUrl"
            alt=""
            class="wf-newsletter__image"
            :class="{ 'wf-newsletter__image--left': config.mediaPosition.value === 'left' }"
        />
    </div>
</template>

<style scoped>
.wf-newsletter {
    --wf-row-gap: var(--wf-newsletter-gap, var(--scale-size-16));
    align-items: flex-start;
    padding: var(--wf-newsletter-padding, var(--scale-size-12));
}

.wf-newsletter__content {
    --wf-stack-gap: var(--wf-newsletter-content-gap, var(--scale-size-12));
    flex: 1;
    min-width: var(--wf-newsletter-content-min-width, var(--scale-size-0));
    overflow-wrap: anywhere;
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
    --wf-surface-bg: var(--wf-newsletter-submit-bg, var(--color-background-brand-default));
    color: var(--wf-newsletter-submit-color, var(--color-text-brand-default));
}

.wf-newsletter__image {
    width: var(--wf-newsletter-image-width, 45%);
    order: var(--wf-newsletter-image-order, 0);
}

.wf-newsletter__image--left {
    --wf-newsletter-image-order: -1;
}
</style>
