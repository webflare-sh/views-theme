<script setup lang="ts">
import { computed } from 'vue';
import {
    MtCollapsible,
    MtCollapsibleContent,
    MtCollapsibleTrigger,
    MtIcon,
    MtSelect,
    MtTextEditor,
    MtTextField,
} from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import CollapsibleActions from '../../shared/CollapsibleActions.vue';
import MediaField from '../../shared/MediaField.vue';
import LinkFields from './LinkFields.vue';
import { HEADING_TAGS, getEffectiveMedia, type SliderItem, type Viewport } from '../types';

const props = defineProps<{
    item: SliderItem;
    index: number;
    isLast: boolean;
    open: boolean;
    viewport: Viewport;
    images: ReadonlyMap<string, string | null>;
}>();

const emit = defineEmits<{
    'update:open': [open: boolean];
    'update:item': [item: SliderItem];
    'move-up': [];
    'move-down': [];
    remove: [];
}>();

const tags = HEADING_TAGS.map(value => ({ value, label: value.toUpperCase() }));
const mediaId = computed(() => props.item.media[props.viewport]);
const image = computed(() => getEffectiveMedia(props.item.media, props.viewport, props.images));

function setHeading(value: unknown): void {
    emit('update:item', { ...props.item, headingTag: HEADING_TAGS.find(tag => tag === value) ?? 'h2' });
}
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
                    {{ item.title.trim() || t('viewsTheme.sw-cms.elements.slider.config.fallback', { index: index + 1 }) }}
                </span>
            </MtCollapsibleTrigger>

            <CollapsibleActions
                :move-up-label="t('viewsTheme.sw-cms.elements.slider.config.moveUp')"
                :move-down-label="t('viewsTheme.sw-cms.elements.slider.config.moveDown')"
                :remove-label="t('viewsTheme.sw-cms.elements.slider.config.remove')"
                :is-first="index === 0"
                :is-last="isLast"
                @move-up="emit('move-up')"
                @move-down="emit('move-down')"
                @remove="emit('remove')"
            />
        </div>

        <MtCollapsibleContent>
            <div v-if="isOpen" class="wf-stack wf-collapsible__fields">
                <MediaField
                    :key="viewport"
                    :label="t('viewsTheme.sw-cms.elements.slider.config.media') + ' · ' + t('viewsTheme.sw-cms.elements.slider.config.' + viewport)"
                    :media-id="mediaId"
                    :image-url="image?.url ?? null"
                    :unavailable="!!mediaId && images.get(mediaId) === null"
                    @update:media-id="emit('update:item', { ...item, media: { ...item.media, [viewport]: $event } })"
                />
                <span v-if="image && image.source !== viewport">
                    {{ t('viewsTheme.sw-cms.elements.slider.config.fallbackImage', {
                        viewport: t('viewsTheme.sw-cms.elements.slider.config.' + image.source),
                    }) }}
                </span>
                <span v-if="!item.title.trim() || !image">
                    {{ t('viewsTheme.sw-cms.elements.slider.config.required') }}
                </span>
                <MtTextField
                    :model-value="item.title"
                    :label="t('viewsTheme.sw-cms.elements.slider.config.title')"
                    required
                    class="wf-field"
                    @update:model-value="emit('update:item', { ...item, title: $event })"
                />
                <MtSelect
                    :model-value="item.headingTag"
                    :options="tags"
                    :label="t('viewsTheme.sw-cms.elements.slider.config.headingTag')"
                    :enable-search="false"
                    hide-clearable-button
                    class="wf-field"
                    @update:model-value="setHeading"
                />
                <MtTextEditor
                    :model-value="item.description"
                    :label="t('viewsTheme.sw-cms.elements.slider.config.description')"
                    class="wf-field"
                    @update:model-value="emit('update:item', { ...item, description: $event })"
                />
                <LinkFields :item="item" @update:item="emit('update:item', $event)" />
            </div>
        </MtCollapsibleContent>
    </MtCollapsible>
</template>

<style scoped src="../../shared/collapsible.css"></style>
