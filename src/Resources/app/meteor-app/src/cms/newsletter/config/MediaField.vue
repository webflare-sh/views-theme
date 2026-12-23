<script setup lang="ts">
import { ref } from 'vue';
import { ui } from '@shopware-ag/meteor-admin-sdk';
import { MtButton } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { isPublicImage } from '../types';

defineProps<{
    mediaId: string | null;
    imageUrl: string | null;
    unavailable: boolean;
}>();

const emit = defineEmits<{
    'update:mediaId': [id: string | null];
}>();

const invalid = ref(false);

async function selectImage(): Promise<void> {
    invalid.value = false;
    await ui.mediaModal.open({
        allowMultiSelect: false,
        defaultTab: 'library',
        fileAccept: 'image/*',
        selectors: ['id', 'url', 'mimeType', 'private'],
        callback: ([media]) => {
            if (!isPublicImage(media)) {
                invalid.value = true;
                return;
            }

            emit('update:mediaId', media.id);
        },
    });
}

function removeImage(): void {
    invalid.value = false;
    emit('update:mediaId', null);
}
</script>

<template>
    <div class="wf-stack wf-media-field" role="group" :aria-label="t('viewsTheme.sw-cms.elements.newsletter.config.label.media')">
        <span>{{ t('viewsTheme.sw-cms.elements.newsletter.config.label.media') }}</span>
        <img v-if="imageUrl" :src="imageUrl" alt="" class="wf-media-field__image" />
        <div class="wf-row wf-media-field__actions">
            <MtButton variant="secondary" size="small" @click="selectImage">
                {{ mediaId
                    ? t('viewsTheme.sw-cms.elements.newsletter.config.actions.replace')
                    : t('viewsTheme.sw-cms.elements.newsletter.config.actions.select') }}
            </MtButton>
            <MtButton v-if="mediaId" variant="tertiary" size="small" @click="removeImage">
                {{ t('viewsTheme.sw-cms.elements.newsletter.config.actions.remove') }}
            </MtButton>
        </div>
        <span v-if="invalid || unavailable" class="wf-media-field__error" role="alert">
            {{ invalid
                ? t('viewsTheme.sw-cms.elements.newsletter.config.invalidImage')
                : t('viewsTheme.sw-cms.elements.newsletter.config.unavailable') }}
        </span>
    </div>
</template>

<style scoped>
.wf-media-field {
    --wf-stack-gap: var(--wf-media-field-gap, var(--scale-size-8));
}

.wf-media-field__image {
    max-width: 100%;
    max-height: var(--wf-media-field-image-max-height, var(--scale-size-160));
    align-self: flex-start;
}

.wf-media-field__actions {
    --wf-row-gap: var(--wf-media-field-actions-gap, var(--scale-size-8));
    flex-wrap: wrap;
}

.wf-media-field__error {
    color: var(--wf-media-field-error-color, var(--color-text-critical-default));
}
</style>
