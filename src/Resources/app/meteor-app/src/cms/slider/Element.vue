<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import { richTextExcerpt } from '../shared/richText';
import { getEffectiveMedia } from './types';
import { useSlider } from './useSlider';
import Preview from './Preview.vue';

const { config, isLoading, images, loadingMedia, mediaError } = useSlider();
const slides = computed(() => config.value.items.value.flatMap(item => {
    const image = getEffectiveMedia(item.media, 'desktop', images.value);
    return item.title.trim() && image ? [{ item, image }] : [];
}));
const first = computed(() => slides.value[0]);
const description = computed(() => richTextExcerpt(first.value?.item.description ?? '', 160));
</script>

<template>
    <div v-if="isLoading || loadingMedia" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>
    <div v-else-if="first" class="wf-surface wf-row wf-slider-element">
        <img :src="first.image.url" alt="" class="wf-slider-element__image" />
        <div class="wf-stack wf-slider-element__copy">
            <strong>{{ first.item.title }}</strong>
            <span v-if="description">{{ description }}</span>
            <strong v-if="first.item.linkType !== 'none' && first.item.linkStyle === 'button'">
                {{ first.item.buttonLabel.trim() || t('viewsTheme.sw-cms.elements.slider.buttonLabel') }}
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
    overflow: hidden;
}

.wf-slider-element__image {
    width: var(--wf-slider-element-image-width, 50%);
    aspect-ratio: var(--wf-slider-element-image-ratio, 16 / 9);
    object-fit: cover;
}

.wf-slider-element__copy {
    --wf-stack-gap: var(--wf-slider-element-copy-gap, var(--scale-size-8));
    padding: var(--wf-slider-element-copy-padding, var(--scale-size-12));
    overflow-wrap: anywhere;
}
</style>
