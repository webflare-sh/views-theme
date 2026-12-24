<script setup lang="ts">
import { MtLoader, MtTextEditor, MtTextField } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { useNewsletter } from '../useNewsletter';
import BackgroundColorField from '../../shared/BackgroundColorField.vue';
import MediaField from '../../shared/MediaField.vue';

const { config, isLoading, imageUrl, imageUnavailable, update } = useNewsletter();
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
            :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.media')"
            :media-id="config.media.value"
            :image-url="imageUrl"
            :loading="!!config.media.value && !imageUrl && !imageUnavailable"
            :unavailable="imageUnavailable"
            @update:media-id="update('media', $event)"
        />

        <BackgroundColorField
            :model-value="config.backgroundColor.value"
            :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.backgroundColor')"
            :help-text="t('viewsTheme.sw-cms.elements.newsletter.config.backgroundColorHelp')"
            :reset-label="t('viewsTheme.sw-cms.elements.newsletter.config.actions.resetColor')"
            @update:model-value="update('backgroundColor', $event)"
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
