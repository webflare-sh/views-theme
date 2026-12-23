<script setup lang="ts">
import { computed, useId } from 'vue';
import { MtButton, MtIcon } from '@shopware-ag/meteor-component-library';
import MtFieldError from '@shopware-ag/meteor-component-library/MtFieldError';
import MtFieldLabel from '@shopware-ag/meteor-component-library/MtFieldLabel';
import { t } from '../../i18n';
import MediaPreview from './MediaPreview.vue';
import { useMediaPicker } from './useMediaPicker';

const props = defineProps<{
    label: string;
    mediaId: string | null;
    imageUrl: string | null;
    unavailable: boolean;
    loading: boolean;
    hint?: string;
}>();

const emit = defineEmits<{
    'update:mediaId': [id: string | null];
}>();

const fieldId = useId();
const { open, remove, opening, error } = useMediaPicker(() => props.mediaId, id => emit('update:mediaId', id));
const fieldError = computed(() => error.value ?? (props.unavailable ? 'unavailable' : null));
</script>

<template>
    <div
        class="wf-stack wf-media-field"
        role="group"
        :aria-label="label"
        :aria-describedby="fieldError ? fieldId + '-error' : undefined"
    >
        <MtFieldLabel :for="fieldId" :has-error="!!fieldError">{{ label }}</MtFieldLabel>
        <div class="wf-row wf-surface wf-media-field__panel" :class="{ 'is--invalid': fieldError }">
            <MediaPreview
                :key="imageUrl ?? ''"
                :image-url="imageUrl"
                :loading="loading"
                :unavailable="unavailable"
                :hint="hint"
            />
            <div class="wf-row wf-media-field__actions">
                <MtButton
                    :id="fieldId"
                    variant="secondary"
                    :disabled="!!opening"
                    :is-loading="opening === 'upload'"
                    @click="open('upload')"
                >
                    <template #iconFront>
                        <MtIcon name="regular-cloud-upload" size="var(--wf-media-field-icon-size, var(--scale-size-16))" decorative />
                    </template>
                    {{ t('viewsTheme.sw-cms.media.actions.upload') }}
                </MtButton>
                <MtButton
                    variant="primary"
                    :disabled="!!opening"
                    :is-loading="opening === 'library'"
                    @click="open('library')"
                >
                    <template #iconFront>
                        <MtIcon name="regular-image" size="var(--wf-media-field-icon-size, var(--scale-size-16))" decorative />
                    </template>
                    {{ t('viewsTheme.sw-cms.media.actions.library') }}
                </MtButton>
                <MtButton
                    v-if="mediaId"
                    variant="critical"
                    ghost
                    square
                    :disabled="!!opening"
                    :aria-label="t('viewsTheme.sw-cms.media.actions.remove')"
                    :title="t('viewsTheme.sw-cms.media.actions.remove')"
                    @click="remove"
                >
                    <MtIcon name="regular-trash" size="var(--wf-media-field-icon-size, var(--scale-size-16))" decorative />
                </MtButton>
            </div>
        </div>
        <MtFieldError
            v-if="fieldError"
            :id="fieldId + '-error'"
            :error="{ detail: 'viewsTheme.sw-cms.media.' + fieldError }"
            role="alert"
        />
    </div>
</template>

<style scoped>
.wf-media-field {
    --wf-stack-gap: var(--wf-media-field-gap, var(--scale-size-8));
}

.wf-media-field__panel {
    --wf-row-gap: var(--wf-media-field-panel-gap, var(--scale-size-16));
    --wf-surface-bg: var(--wf-media-field-panel-bg, var(--color-background-primary-default));
    padding: var(--wf-media-field-panel-padding, var(--scale-size-12));
    flex-wrap: wrap;

    &.is--invalid {
        --wf-surface-border-color: var(--wf-media-field-error-border-color, var(--color-border-critical-default));
    }
}

.wf-media-field__actions {
    --wf-row-gap: var(--wf-media-field-actions-gap, var(--scale-size-8));
    flex-wrap: wrap;
}
</style>
