<script setup lang="ts">
import { computed, ref } from 'vue';
import { MtButton, MtLoader, MtNumberField, MtTextField } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { addItem, moveItem, removeItem } from '../types';
import { useFeatureItems } from '../useFeatureItems';
import ItemCollapsible from './ItemCollapsible.vue';

const { config, isLoading, images, update } = useFeatureItems();
const items = computed(() => config.value.items.value);
const expanded = ref(new Set<string>());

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

    <div v-else class="wf-stack wf-feature-items-config">
        <MtTextField
            :model-value="config.title.value"
            :label="t('viewsTheme.sw-cms.elements.featureItems.config.label.title')"
            :placeholder="t('viewsTheme.sw-cms.elements.featureItems.config.placeholder.title')"
            class="wf-field"
            @update:model-value="update('title', $event)"
        />
        <MtNumberField
            :model-value="config.elMinWidth.value"
            :label="t('viewsTheme.sw-cms.elements.featureItems.config.label.elMinWidth')"
            :placeholder="t('viewsTheme.sw-cms.elements.featureItems.config.placeholder.elMinWidth')"
            :help-text="t('viewsTheme.sw-cms.elements.featureItems.config.helpText.elMinWidth')"
            number-type="int"
            :min="1"
            allow-empty
            class="wf-field"
            @update:model-value="update('elMinWidth', $event)"
        >
            <template #suffix>px</template>
        </MtNumberField>

        <div class="wf-stack wf-feature-items-config__items">
            <strong>{{ t('viewsTheme.sw-cms.elements.featureItems.config.label.items') }}</strong>
            <ItemCollapsible
                v-for="(item, index) in items"
                :key="item.id"
                :item="item"
                :index="index"
                :is-last="index === items.length - 1"
                :open="expanded.has(item.id)"
                :image-url="item.mediaId ? images.get(item.mediaId) : undefined"
                @update:open="$event ? expanded.add(item.id) : expanded.delete(item.id)"
                @update:item="update('items', items.with(index, $event))"
                @move-up="update('items', moveItem(items, index, -1))"
                @move-down="update('items', moveItem(items, index, 1))"
                @remove="remove(item.id)"
            />
            <MtButton variant="secondary" size="small" @click="add">
                {{ t('viewsTheme.sw-cms.elements.featureItems.config.actions.add') }}
            </MtButton>
        </div>
    </div>
</template>

<style scoped>
.wf-feature-items-config {
    --wf-stack-gap: var(--wf-feature-items-config-gap, var(--scale-size-24));
    padding-block: var(--wf-feature-items-config-padding-block, var(--scale-size-8));
    padding-inline: var(--wf-feature-items-config-padding-inline, var(--scale-size-2));
}

.wf-feature-items-config__items {
    --wf-stack-gap: var(--wf-feature-items-config-items-gap, var(--scale-size-16));
}
</style>
