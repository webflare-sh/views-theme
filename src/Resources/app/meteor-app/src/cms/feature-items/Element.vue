<script setup lang="ts">
import { computed } from 'vue';
import { MtLoader } from '@shopware-ag/meteor-component-library';
import { t } from '../../i18n';
import Preview from './Preview.vue';
import { useFeatureItems } from './useFeatureItems';

const { config, images, isLoading } = useFeatureItems();

function excerpt(html: string): string {
    const template = document.createElement('template');
    template.innerHTML = html;
    template.content.querySelectorAll('script, style').forEach(node => node.remove());
    template.content.querySelectorAll('br, p, li, div').forEach(node => node.after(' '));
    const text = template.content.textContent?.trim() ?? '';
    return text.length > 160 ? text.slice(0, 160) + '…' : text;
}

const items = computed(() => config.value.items.value.map(item => ({
    id: item.id,
    title: item.title.trim(),
    description: excerpt(item.description),
    imageUrl: item.mediaId ? images.value.get(item.mediaId) : null,
})).filter(item => item.title || item.description || item.imageUrl));
</script>

<template>
    <div v-if="isLoading" class="wf-loading" role="status" aria-busy="true">
        <MtLoader :backdrop="false" />
    </div>
    <div v-else class="wf-stack wf-feature-items">
        <strong v-if="config.title.value.trim()" class="wf-feature-items__title">{{ config.title.value }}</strong>
        <div v-if="items.length" class="wf-row wf-feature-items__items">
            <div v-for="item in items" :key="item.id" class="wf-stack wf-feature-items__item">
                <img v-if="item.imageUrl" :src="item.imageUrl" alt="" class="wf-feature-items__image" />
                <strong v-if="item.title">{{ item.title }}</strong>
                <span v-if="item.description">{{ item.description }}</span>
            </div>
        </div>
        <Preview v-else-if="config.items.value.length" embedded />
        <span v-else>{{ t('viewsTheme.sw-cms.elements.featureItems.empty') }}</span>
    </div>
</template>

<style scoped>
.wf-feature-items {
    --wf-stack-gap: var(--wf-feature-items-gap, var(--scale-size-16));
    padding: var(--wf-feature-items-padding, var(--scale-size-12));
    text-align: center;
    overflow-wrap: anywhere;
}

.wf-feature-items__title {
    font-size: var(--wf-feature-items-title-size, var(--font-size-l));
}

.wf-feature-items__items {
    --wf-row-gap: var(--wf-feature-items-items-gap, var(--scale-size-16));
    flex-wrap: wrap;
    align-items: flex-start;
}

.wf-feature-items__item {
    --wf-stack-gap: var(--wf-feature-items-item-gap, var(--scale-size-8));
    flex: 1 1 var(--wf-feature-items-item-width, var(--scale-size-160));
    align-items: center;
    min-width: var(--wf-feature-items-item-min-width, var(--scale-size-0));
}

.wf-feature-items__image {
    max-width: 100%;
}
</style>
