<script setup lang="ts">
import { computed } from 'vue';
import { MtSelect, MtSwitch, MtTextField } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import { LINK_TYPES, TARGET_FIELDS, type SliderItem } from '../types';
import EntityPicker from './EntityPicker.vue';

const props = defineProps<{ item: SliderItem }>();
const emit = defineEmits<{ 'update:item': [item: SliderItem] }>();
const linkTypes = computed(() => LINK_TYPES.map(value => ({ value, label: t('viewsTheme.sw-cms.elements.slider.config.' + value) })));
const styles = computed(() => ['full', 'button'].map(value => ({ value, label: t('viewsTheme.sw-cms.elements.slider.config.' + value) })));

function setType(value: unknown): void {
    const linkType = LINK_TYPES.find(type => type === value) ?? 'none';
    emit('update:item', { ...props.item, linkType });
}

function validUrl(url: string): boolean {
    const value = url.trim();
    if (/[\s\\\x00-\x1f\x7f]/.test(value)) {
        return false;
    }
    return /^\/(?!\/)|^#./.test(value) || (/^https?:\/\/[^/]/i.test(value) && URL.canParse(value));
}
</script>

<template>
    <MtSelect
        :model-value="item.linkType"
        :label="t('viewsTheme.sw-cms.elements.slider.config.linkType')"
        :options="linkTypes"
        :enable-search="false"
        hide-clearable-button
        class="wf-field"
        @update:model-value="setType"
    />
    <template v-if="item.linkType !== 'none'">
        <template v-if="item.linkType === 'url'">
            <MtTextField
                :model-value="item.url"
                :label="t('viewsTheme.sw-cms.elements.slider.config.url')"
                class="wf-field"
                @update:model-value="emit('update:item', { ...item, url: $event })"
            />
            <span v-if="item.url && !validUrl(item.url)" role="alert">
                {{ t('viewsTheme.sw-cms.elements.slider.config.invalidUrl') }}
            </span>
        </template>
        <EntityPicker
            v-else
            :key="item.linkType"
            :entity="item.linkType"
            :model-value="item[TARGET_FIELDS[item.linkType]]"
            @update:model-value="emit('update:item', { ...item, [TARGET_FIELDS[item.linkType]]: $event })"
        />
        <MtSwitch
            :model-value="item.newTab"
            :label="t('viewsTheme.sw-cms.elements.slider.config.newTab')"
            class="wf-field"
            @update:model-value="emit('update:item', { ...item, newTab: $event })"
        />
        <MtSelect
            :model-value="item.linkStyle"
            :label="t('viewsTheme.sw-cms.elements.slider.config.linkStyle')"
            :options="styles"
            :enable-search="false"
            hide-clearable-button
            class="wf-field"
            @update:model-value="emit('update:item', { ...item, linkStyle: $event === 'button' ? 'button' : 'full' })"
        />
        <MtTextField
            v-if="item.linkStyle === 'button'"
            :model-value="item.buttonLabel"
            :label="t('viewsTheme.sw-cms.elements.slider.config.buttonLabel')"
            :placeholder="t('viewsTheme.sw-cms.elements.slider.buttonLabel')"
            class="wf-field"
            @update:model-value="emit('update:item', { ...item, buttonLabel: $event })"
        />
    </template>
</template>
