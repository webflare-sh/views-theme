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
import BackgroundColorField from '../../shared/BackgroundColorField.vue';
import CollapsibleActions from '../../shared/CollapsibleActions.vue';
import MediaField from '../../shared/MediaField.vue';
import AlignmentField from './AlignmentField.vue';
import LinkFields from './LinkFields.vue';
import { HEADING_TAGS, getEffectiveMedia, isRenderableSlide, type SliderItem, type Viewport } from '../types';

const props = defineProps<{
    item: SliderItem;
    index: number;
    isLast: boolean;
    open: boolean;
    viewport: Viewport;
    images: ReadonlyMap<string, string | null>;
    loadingMedia: boolean;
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
const pending = computed(() => {
    const ids = mediaId.value ? [mediaId.value] : Object.values(props.item.media);
    return props.loadingMedia && ids.some(id => id && !props.images.has(id));
});
const fallbackHint = computed(() => {
    const source = image.value?.source;
    if (source && source !== props.viewport && !pending.value) {
        return t('viewsTheme.sw-cms.elements.slider.config.fallbackImage', {
            viewport: t('viewsTheme.sw-cms.elements.slider.config.' + source),
        });
    }
});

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
                    :image-url="pending ? null : image?.url ?? null"
                    :loading="pending"
                    :unavailable="!!mediaId && !pending && !images.get(mediaId)"
                    :hint="fallbackHint"
                    @update:media-id="emit('update:item', { ...item, media: { ...item.media, [viewport]: $event } })"
                />
                <BackgroundColorField
                    :model-value="item.backgroundColor"
                    :label="t('viewsTheme.sw-cms.elements.slider.config.backgroundColor')"
                    :help-text="t('viewsTheme.sw-cms.elements.slider.config.backgroundColorHelp')"
                    :reset-label="t('viewsTheme.sw-cms.elements.slider.config.resetColor')"
                    @update:model-value="emit('update:item', { ...item, backgroundColor: $event })"
                />
                <AlignmentField
                    :model-value="item.alignment"
                    @update:model-value="emit('update:item', { ...item, alignment: $event })"
                />
                <span v-if="!isRenderableSlide(item)">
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
