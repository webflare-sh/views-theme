<script setup lang="ts">
import { MtButton, MtLoader, MtTextEditor, MtTextField } from '@shopware-ag/meteor-component-library';
import MtColorpicker from '@shopware-ag/meteor-component-library/MtColorpicker';
import { t } from '../../../i18n';
import { useNewsletter } from '../useNewsletter';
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
            :unavailable="imageUnavailable"
            @update:media-id="update('media', $event)"
        />

        <div class="wf-stack wf-newsletter-config__color">
            <MtColorpicker
                :model-value="config.backgroundColor.value"
                :label="t('viewsTheme.sw-cms.elements.newsletter.config.label.backgroundColor')"
                :help-text="t('viewsTheme.sw-cms.elements.newsletter.config.backgroundColorHelp')"
                color-output="hex"
                :alpha="false"
                class="wf-field"
                @update:model-value="update('backgroundColor', $event ?? '')"
            />
            <MtButton
                v-if="config.backgroundColor.value"
                variant="tertiary"
                size="small"
                @click="update('backgroundColor', '')"
            >
                {{ t('viewsTheme.sw-cms.elements.newsletter.config.actions.resetColor') }}
            </MtButton>
        </div>
    </div>
</template>

<style scoped>
.wf-newsletter-config {
    --wf-stack-gap: var(--wf-newsletter-config-gap, var(--scale-size-24));
    padding-block: var(--wf-newsletter-config-padding-block, var(--scale-size-8));
    padding-inline: var(--wf-newsletter-config-padding-inline, var(--scale-size-2));
}

.wf-newsletter-config__color {
    --wf-stack-gap: var(--wf-newsletter-config-color-gap, var(--scale-size-8));
}
</style>
