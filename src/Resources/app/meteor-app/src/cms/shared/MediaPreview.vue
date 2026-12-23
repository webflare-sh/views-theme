<script setup lang="ts">
import { computed, ref } from 'vue';
import { MtIcon, MtLoader, MtText } from '@shopware-ag/meteor-component-library';
import MtFieldHint from '@shopware-ag/meteor-component-library/MtFieldHint';
import { t } from '../../i18n';
import { imageFileName } from './media';

const props = defineProps<{
    imageUrl: string | null;
    loading: boolean;
    unavailable: boolean;
    hint?: string;
}>();

const name = computed(() => props.imageUrl ? imageFileName(props.imageUrl) : '');
const dimensions = ref<{ width: number; height: number } | null>(null);
const failed = ref(false);
const busy = computed(() => props.loading || (!!props.imageUrl && !dimensions.value && !failed.value));

function loaded(event: Event): void {
    const image = event.currentTarget as HTMLImageElement;
    dimensions.value = { width: image.naturalWidth, height: image.naturalHeight };
}
</script>

<template>
    <div class="wf-row wf-media-preview" aria-live="polite" :aria-busy="busy">
        <div class="wf-media-preview__thumbnail">
            <img
                v-if="imageUrl && !failed"
                :src="imageUrl"
                alt=""
                class="wf-media-preview__image"
                @load="loaded"
                @error="failed = true"
            />
            <MtLoader v-if="busy" :backdrop="false" />
            <MtIcon
                v-else-if="!imageUrl || failed"
                name="regular-image"
                size="var(--wf-media-preview-icon-size, var(--scale-size-24))"
                decorative
            />
        </div>
        <div class="wf-stack wf-media-preview__info">
            <MtText v-if="name" as="span" size="xs" weight="medium" class="wf-media-preview__name" :title="name">
                {{ name }}
            </MtText>
            <MtText v-else as="span" size="xs" color="color-text-secondary-default">
                {{ loading ? t('viewsTheme.sw-cms.media.loading')
                    : unavailable ? t('viewsTheme.sw-cms.media.previewFailed') : t('viewsTheme.sw-cms.media.empty') }}
            </MtText>
            <MtText v-if="failed" as="span" size="xs" color="color-text-critical-default">
                {{ t('viewsTheme.sw-cms.media.previewFailed') }}
            </MtText>
            <MtText v-else-if="dimensions" as="span" size="xs" color="color-text-secondary-default">
                {{ t('viewsTheme.sw-cms.media.dimensions', dimensions) }}
            </MtText>
            <MtFieldHint v-if="hint">{{ hint }}</MtFieldHint>
        </div>
    </div>
</template>

<style scoped>
.wf-media-preview {
    --wf-row-gap: var(--wf-media-preview-gap, var(--scale-size-12));
    flex: 1 1 var(--wf-media-preview-basis, var(--scale-size-224));
    min-width: var(--wf-media-preview-min-width, var(--scale-size-0));
}

.wf-media-preview__thumbnail {
    display: grid;
    place-items: center;
    position: relative;
    flex: none;
    width: var(--wf-media-preview-thumbnail-width, var(--scale-size-96));
    aspect-ratio: var(--wf-media-preview-thumbnail-ratio, 4 / 3);
    overflow: hidden;
    border-radius: var(--wf-media-preview-thumbnail-radius, var(--border-radius-xs));
    background: var(--wf-media-preview-thumbnail-bg, var(--color-background-tertiary-default));
    color: var(--wf-media-preview-thumbnail-color, var(--color-icon-secondary-default));
}

.wf-media-preview__image {
    position: absolute;
    width: 100%;
    height: 100%;
    object-fit: contain;
}

.wf-media-preview__info {
    --wf-stack-gap: var(--wf-media-preview-info-gap, var(--scale-size-2));
    min-width: var(--wf-media-preview-info-min-width, var(--scale-size-0));
}

.wf-media-preview__name {
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
}
</style>
