<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader, MtSelect, MtTextEditor, MtTextField } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { useNewsletter } from '../useNewsletter';
import MediaField from './MediaField.vue';

const { config, isLoading, imageUrl, imageUnavailable, update } = useNewsletter();
const positions = computed(() => [
    { id: 'left', value: 'left', label: t('viewsTheme.sw-cms.elements.newsletter.config.positions.left') },
    { id: 'right', value: 'right', label: t('viewsTheme.sw-cms.elements.newsletter.config.positions.right') },
]);
</script>

<template>
    <div v-if="isLoading" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>

    <div v-else class="wf-stack wf-newsletter-config">
        <MtTextField
            :model-value="config.title.value"
            :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.title')"
            class="wf-field"
            @update:model-value="update('title', $event)"
        />

        <MtTextEditor
            :model-value="config.text.value"
            :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.text')"
            class="wf-field"
            @update:model-value="update('text', $event)"
        />

        <MediaField
            :media-id="config.media.value"
            :image-url="imageUrl"
            :unavailable="imageUnavailable"
            @update:media-id="update('media', $event)"
        />

        <MtSelect
            v-if="config.media.value"
            :model-value="config.mediaPosition.value"
            :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.mediaPosition')"
            :options="positions"
            :hide-clearable-button="true"
            :enable-search="false"
            class="wf-field"
            @update:model-value="update('mediaPosition', $event === 'left' ? 'left' : 'right')"
        />
    </div>
</template>

<style scoped>
.wf-newsletter-config {
    --wf-stack-gap: var(--wf-newsletter-config-gap, var(--scale-size-24));
    padding-block: var(--wf-newsletter-config-padding-block, var(--scale-size-8));
    padding-inline: var(--wf-newsletter-config-padding-inline, var(--scale-size-2));
}
</style>
