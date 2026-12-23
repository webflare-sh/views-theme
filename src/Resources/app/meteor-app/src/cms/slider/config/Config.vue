<script setup lang="ts">
import { computed, ref } from 'vue';
import { MtButton, MtLoader, MtNumberField, MtSwitch } from '@shopware-ag/meteor-component-library';
import MtSegmentedControl from '@shopware-ag/meteor-component-library/MtSegmentedControl';
import { t } from '../../../i18n';
import { addItem, getInheritedRatio, moveItem, normalizeInterval, removeItem, VIEWPORTS, type Viewport } from '../types';
import { useSlider } from '../useSlider';
import MaxHeightField from './MaxHeightField.vue';
import SlideCollapsible from './SlideCollapsible.vue';

const { config, isLoading, images, loadingMedia, mediaError, retryMedia, update } = useSlider();
const items = computed(() => config.value.items.value);
const expanded = ref(new Set<string>());
const viewport = ref<Viewport>('mobile');
const actions = computed(() => VIEWPORTS.map(id => ({
    id,
    label: t('viewsTheme.sw-cms.elements.slider.config.' + id),
    isPressed: viewport.value === id,
    onClick: () => { viewport.value = id; },
})));
const ratios = computed(() => config.value.aspectRatio.value);
const current = computed(() => ratios.value[viewport.value]);
const inherited = computed(() => getInheritedRatio(ratios.value, viewport.value));

function setDimension(key: 'width' | 'height', value: number | null): void {
    update('aspectRatio', { ...ratios.value, [viewport.value]: { ...current.value, [key]: value } });
}

function add(): void {
    const next = addItem(items.value);
    expanded.value.add(next[next.length - 1].id);
    update('items', next);
}

function remove(id: string): void {
    expanded.value.delete(id);
    update('items', removeItem(items.value, id));
}
</script>

<template>
    <div v-if="isLoading" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>

    <div v-else class="wf-stack wf-slider-config">
        <MtSegmentedControl
            :actions="actions"
            role="group"
            :aria-label="t('viewsTheme.sw-cms.elements.slider.config.viewport')"
        />
        <strong>{{ t('viewsTheme.sw-cms.elements.slider.config.aspectRatio') }}</strong>
        <div :key="viewport" class="wf-row">
            <MtNumberField
                :model-value="current.width"
                :label="t('viewsTheme.sw-cms.elements.slider.config.width')"
                :placeholder="String(inherited.value.width)"
                number-type="int"
                :min="1"
                allow-empty
                class="wf-field"
                @update:model-value="setDimension('width', $event)"
            />
            <MtNumberField
                :model-value="current.height"
                :label="t('viewsTheme.sw-cms.elements.slider.config.height')"
                :placeholder="String(inherited.value.height)"
                number-type="int"
                :min="1"
                allow-empty
                class="wf-field"
                @update:model-value="setDimension('height', $event)"
            />
        </div>
        <span v-if="!current.width || !current.height">
            <template v-if="current.width || current.height">
                {{ t('viewsTheme.sw-cms.elements.slider.config.incompleteRatio') }}
            </template>
            {{ inherited.source
                ? t('viewsTheme.sw-cms.elements.slider.config.inherited', { viewport: t('viewsTheme.sw-cms.elements.slider.config.' + inherited.source) })
                : t('viewsTheme.sw-cms.elements.slider.config.defaultRatio') }}
            ({{ inherited.value.width }} / {{ inherited.value.height }})
        </span>
        <MaxHeightField
            :key="'max-height-' + viewport"
            :viewport="viewport"
            :model-value="config.maxHeight.value"
            @update:model-value="update('maxHeight', $event)"
        />
        <MtSwitch
            :model-value="config.autoplay.value"
            :label="t('viewsTheme.sw-cms.elements.slider.config.autoplay')"
            class="wf-field"
            @update:model-value="update('autoplay', $event)"
        />
        <MtNumberField
            :model-value="config.autoplayInterval.value"
            :label="t('viewsTheme.sw-cms.elements.slider.config.autoplayInterval')"
            number-type="int"
            :min="1"
            :disabled="!config.autoplay.value"
            class="wf-field"
            @update:model-value="update('autoplayInterval', normalizeInterval($event))"
        >
            <template #suffix>ms</template>
        </MtNumberField>

        <strong>{{ t('viewsTheme.sw-cms.elements.slider.config.items') }}</strong>
        <span v-if="loadingMedia" role="status">{{ t('viewsTheme.sw-cms.elements.slider.config.loading') }}</span>
        <div v-else-if="mediaError" role="alert">
            {{ t('viewsTheme.sw-cms.elements.slider.config.error') }}
            <MtButton variant="tertiary" size="small" @click="retryMedia">
                {{ t('viewsTheme.sw-cms.elements.slider.config.retry') }}
            </MtButton>
        </div>
        <SlideCollapsible
            v-for="(item, index) in items"
            :key="item.id"
            :item="item"
            :index="index"
            :is-last="index === items.length - 1"
            :open="expanded.has(item.id)"
            :viewport="viewport"
            :images="images"
            :loading-media="loadingMedia"
            @update:open="$event ? expanded.add(item.id) : expanded.delete(item.id)"
            @update:item="update('items', items.with(index, $event))"
            @move-up="update('items', moveItem(items, index, -1))"
            @move-down="update('items', moveItem(items, index, 1))"
            @remove="remove(item.id)"
        />
        <MtButton variant="secondary" size="small" @click="add">
            {{ t('viewsTheme.sw-cms.elements.slider.config.add') }}
        </MtButton>
    </div>
</template>

<style scoped>
.wf-slider-config {
    padding-block: var(--wf-slider-config-padding-block, var(--scale-size-8));
    padding-inline: var(--wf-slider-config-padding-inline, var(--scale-size-2));
}
</style>
