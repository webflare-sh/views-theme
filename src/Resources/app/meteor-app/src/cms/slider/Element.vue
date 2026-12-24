<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import { richTextExcerpt } from '../shared/richText';
import { getEffectiveMedia, isRenderableSlide } from './types';
import { useSlider } from './useSlider';
import Preview from './Preview.vue';

const { config, isLoading, images, loadingMedia, mediaError } = useSlider();
const slides = computed(() => config.value.items.value.filter(isRenderableSlide));
const first = computed(() => slides.value[0]);
const image = computed(() => first.value && getEffectiveMedia(first.value.media, 'desktop', images.value));
const description = computed(() => richTextExcerpt(first.value?.description ?? '', 160));
</script>

<template>
    <div v-if="isLoading || loadingMedia" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>
    <div
        v-else-if="first"
        class="wf-surface wf-row wf-slider-element"
        :class="{ 'wf-slider-element--solid': !image }"
    >
        <img v-if="image" :src="image.url" alt="" class="wf-slider-element__image" />
        <svg v-else-if="first.backgroundColor" class="wf-slider-element__background" aria-hidden="true">
            <rect width="100%" height="100%" :fill="first.backgroundColor" />
        </svg>
        <div class="wf-stack wf-slider-element__copy" :class="'wf-slider-element__copy--' + first.alignment">
            <strong>{{ first.title }}</strong>
            <span v-if="description">{{ description }}</span>
            <strong v-if="first.linkType !== 'none' && first.linkStyle === 'button'">
                {{ first.buttonLabel.trim() || t('viewsTheme.sw-cms.elements.slider.buttonLabel') }}
            </strong>
            <span>{{ t('viewsTheme.sw-cms.elements.slider.count', { total: slides.length }) }}</span>
        </div>
    </div>
    <span v-else-if="mediaError">{{ t('viewsTheme.sw-cms.elements.slider.config.error') }}</span>
    <Preview v-else-if="config.items.value.length" embedded />
    <span v-else>{{ t('viewsTheme.sw-cms.elements.slider.empty') }}</span>
</template>

<style scoped>
.wf-slider-element {
    --wf-row-gap: var(--wf-slider-element-gap, var(--scale-size-16));
    position: relative;
    isolation: isolate;
    color: var(--wf-slider-element-color, var(--color-text-primary-default));
    overflow: hidden;
}

.wf-slider-element--solid {
    --wf-surface-bg: var(--wf-slider-element-bg, var(--color-static-black));
    --wf-slider-element-color: var(--color-static-white);
}

.wf-slider-element__background {
    position: absolute;
    inset: var(--wf-slider-element-background-inset, var(--scale-size-0));
    z-index: -1;
    width: 100%;
    height: 100%;
}

.wf-slider-element__image {
    width: var(--wf-slider-element-image-width, 50%);
    aspect-ratio: var(--wf-slider-element-image-ratio, 16 / 9);
    object-fit: cover;
}

.wf-slider-element__copy {
    --wf-stack-gap: var(--wf-slider-element-copy-gap, var(--scale-size-8));
    flex: 1;
    text-align: var(--wf-slider-element-copy-alignment, start);
    padding: var(--wf-slider-element-copy-padding, var(--scale-size-12));
    overflow-wrap: anywhere;

    &.wf-slider-element__copy--center {
        --wf-slider-element-copy-alignment: center;
    }

    &.wf-slider-element__copy--end {
        --wf-slider-element-copy-alignment: end;
    }
}
</style>
