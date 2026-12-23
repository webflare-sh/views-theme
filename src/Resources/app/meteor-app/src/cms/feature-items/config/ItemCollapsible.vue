<script setup lang="ts">
import {
    MtCollapsible,
    MtCollapsibleContent,
    MtCollapsibleTrigger,
    MtIcon,
    MtTextEditor,
    MtTextField,
} from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import CollapsibleActions from '../../shared/CollapsibleActions.vue';
import MediaField from '../../shared/MediaField.vue';
import type { FeatureItem } from '../types';

defineProps<{
    item: FeatureItem;
    index: number;
    isLast: boolean;
    open: boolean;
    imageUrl?: string | null;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
    'update:item': [item: FeatureItem];
    'move-up': [];
    'move-down': [];
    remove: [];
}>();
</script>

<template>
    <MtCollapsible
        v-slot="{ open: isOpen }"
        :open="open"
        class="wf-surface wf-collapsible"
        @update:open="emit('update:open', $event)"
    >
        <div class="wf-row wf-collapsible__header">
            <MtCollapsibleTrigger class="wf-row wf-button-reset wf-collapsible__trigger">
                <MtIcon
                    name="regular-chevron-right-s"
                    size="var(--wf-collapsible-chevron-size, var(--scale-size-10))"
                    class="wf-collapsible__chevron"
                    :class="{ 'is--open': isOpen }"
                />
                <span class="wf-collapsible__title">
                    {{ item.title.trim() || t('viewsTheme.sw-cms.elements.featureItems.config.fallback', { index: index + 1 }) }}
                </span>
            </MtCollapsibleTrigger>

            <CollapsibleActions
                :move-up-label="t('viewsTheme.sw-cms.elements.featureItems.config.actions.moveUp')"
                :move-down-label="t('viewsTheme.sw-cms.elements.featureItems.config.actions.moveDown')"
                :remove-label="t('viewsTheme.sw-cms.elements.featureItems.config.actions.remove')"
                :is-first="index === 0"
                :is-last="isLast"
                @move-up="emit('move-up')"
                @move-down="emit('move-down')"
                @remove="emit('remove')"
            />
        </div>

        <MtCollapsibleContent>
            <div class="wf-stack wf-collapsible__fields">
                <MtTextField
                    :model-value="item.title"
                    :label="t('viewsTheme.sw-cms.elements.featureItems.config.label.itemTitle')"
                    :placeholder="t('viewsTheme.sw-cms.elements.featureItems.config.placeholder.itemTitle')"
                    class="wf-field"
                    @update:model-value="emit('update:item', { ...item, title: $event })"
                />
                <MtTextEditor
                    :model-value="item.description"
                    :label="t('viewsTheme.sw-cms.elements.featureItems.config.label.description')"
                    :placeholder="t('viewsTheme.sw-cms.elements.featureItems.config.placeholder.description')"
                    class="wf-field"
                    @update:model-value="emit('update:item', { ...item, description: $event })"
                />
                <MediaField
                    :label="t('viewsTheme.sw-cms.elements.featureItems.config.label.media')"
                    :media-id="item.mediaId"
                    :image-url="imageUrl ?? null"
                    :loading="!!item.mediaId && imageUrl === undefined"
                    :unavailable="imageUrl === null"
                    @update:media-id="emit('update:item', { ...item, mediaId: $event })"
                />
            </div>
        </MtCollapsibleContent>
    </MtCollapsible>
</template>

<style scoped src="../../shared/collapsible.css"></style>
