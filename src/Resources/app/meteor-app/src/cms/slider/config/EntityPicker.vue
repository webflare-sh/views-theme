<script setup lang="ts">
import { MtButton, MtSelect, MtTextField } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import type { EntityType } from '../types';
import { useEntitySearch } from '../useEntitySearch';

const props = defineProps<{ type: EntityType; modelValue: string | null }>();
const emit = defineEmits<{ 'update:modelValue': [value: string | null] }>();
const { term, options, results, loading, failed, unavailable, hasMore, load } = useEntitySearch(props.type, () => props.modelValue);
</script>

<template>
    <MtTextField
        v-model="term"
        :label="t('viewsTheme.sw-cms.elements.slider.config.search')"
        class="wf-field"
    />
    <MtSelect
        :model-value="modelValue"
        :options="options"
        :is-loading="loading"
        :label="t('viewsTheme.sw-cms.elements.slider.config.' + type)"
        :enable-search="false"
        class="wf-field"
        @update:model-value="emit('update:modelValue', typeof $event === 'string' ? $event : null)"
    />
    <span v-if="unavailable" role="alert">{{ t('viewsTheme.sw-cms.elements.slider.config.unavailable') }}</span>
    <span v-if="loading" role="status">{{ t('viewsTheme.sw-cms.elements.slider.config.loading') }}</span>
    <template v-else-if="failed">
        <span role="alert">{{ t('viewsTheme.sw-cms.elements.slider.config.error') }}</span>
        <MtButton size="small" variant="tertiary" @click="load">
            {{ t('viewsTheme.sw-cms.elements.slider.config.retry') }}
        </MtButton>
    </template>
    <span v-else-if="!results.length" role="status">{{ t('viewsTheme.sw-cms.elements.slider.config.noResults') }}</span>
    <MtButton v-else-if="hasMore" size="small" variant="tertiary" @click="load">
        {{ t('viewsTheme.sw-cms.elements.slider.config.loadMore') }}
    </MtButton>
</template>
