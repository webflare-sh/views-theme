<script setup lang="ts">
import { ref } from 'vue';
import { MtButton, MtTextField } from '@shopware-ag/meteor-component-library';
import {
    createGroupId,
    type ProductGroupsTabConfig,
    type ProductGroupsTabGroup,
    type SelectOption,
} from '../types';
import GroupCollapsible from './GroupCollapsible.vue';
import { t } from '../../../i18n';

const props = defineProps<{
    config: ProductGroupsTabConfig;
    productStreamOptions: SelectOption[];
    categoryOptions: SelectOption[];
    entityNames: Record<string, string>;
}>();

const emit = defineEmits<{
    'update:config': [config: ProductGroupsTabConfig];
}>();

const openGroups = ref<Record<string, boolean>>({});

function emitGroups(groups: ProductGroupsTabGroup[]): void {
    emit('update:config', {
        ...props.config,
        groups: {
            ...props.config.groups,
            value: groups,
        },
    });
}

function onTitleChange(value: string): void {
    emit('update:config', {
        ...props.config,
        title: {
            ...props.config.title,
            value,
        },
    });
}

function onAddGroup(): void {
    const id = createGroupId();
    openGroups.value[id] = true;
    emitGroups([
        ...props.config.groups.value,
        {
            id,
            sourceType: 'product_stream',
            productStreamId: null,
            categoryId: null,
            name: '',
            showCategoryButton: false,
        },
    ]);
}

function onRemoveGroup(index: number): void {
    const next = [...props.config.groups.value];
    const [removed] = next.splice(index, 1);
    if (removed) {
        delete openGroups.value[removed.id];
    }
    emitGroups(next);
}

function onToggleGroupOpen(groupId: string, open: boolean): void {
    openGroups.value[groupId] = open;
}

function onMoveGroup(index: number, delta: number): void {
    const target = index + delta;
    const next = [...props.config.groups.value];
    if (target < 0 || target >= next.length) {
        return;
    }

    const [moved] = next.splice(index, 1);
    if (!moved) {
        return;
    }

    next.splice(target, 0, moved);
    emitGroups(next);
}

function onUpdateGroup(index: number, nextGroup: ProductGroupsTabGroup): void {
    const next = [...props.config.groups.value];
    next[index] = nextGroup;
    emitGroups(next);
}
</script>

<template>
    <div class="wf-pgt-config-tab">
        <MtTextField
            :model-value="config.title.value"
            :label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.title')"
            :placeholder="t('viewsTheme.sw-cms.elements.productGroupsTab.config.placeholder.title')"
            class="wf-pgt-config-tab__field"
            @update:model-value="onTitleChange"
        />

        <div class="wf-pgt-config-tab__item">
            <span class="wf-pgt-config-tab__item-title">
                {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.label.groups') }}
            </span>

            <div
                v-if="config.groups.value.length === 0"
                class="wf-pgt-config-tab__empty"
            >
                {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.emptyGroups') }}
            </div>

            <div class="wf-pgt-config-tab__groups-container">
                <GroupCollapsible
                    v-for="(group, index) in config.groups.value"
                    :key="group.id"
                    :group="group"
                    :index="index"
                    :is-first="index === 0"
                    :is-last="index === config.groups.value.length - 1"
                    :open="Boolean(openGroups[group.id])"
                    :product-stream-options="productStreamOptions"
                    :category-options="categoryOptions"
                    :entity-names="entityNames"
                    @update:open="onToggleGroupOpen(group.id, $event)"
                    @update:group="onUpdateGroup(index, $event)"
                    @move-up="onMoveGroup(index, -1)"
                    @move-down="onMoveGroup(index, 1)"
                    @remove="onRemoveGroup(index)"
                />
            </div>

            <MtButton
                variant="secondary"
                size="small"
                @click="onAddGroup"
            >
                {{ t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.addGroup') }}
            </MtButton>
        </div>
    </div>
</template>

<style scoped>
.wf-pgt-config-tab {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-config-tab-gap, var(--scale-size-32));
}

.wf-pgt-config-tab__item {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-config-tab-gap, var(--scale-size-20));
}

.wf-pgt-config-tab__item-title {
    font-size: var(--wf-pgt-config-tab-groups-label-font-size, var(--font-size-s));
    font-weight: var(--wf-pgt-config-tab-groups-label-font-weight, var(--font-weight-bold));
    color: var(--wf-pgt-config-tab-groups-label-color, var(--color-text-primary-default));
}

.wf-pgt-config-tab__field {
    margin: var(--wf-pgt-config-tab-field-margin, var(--scale-size-0));
    min-height: var(--wf-pgt-config-tab-field-min-height, var(--scale-size-0));
}

.wf-pgt-config-tab__groups-container {
    display: flex;
    flex-direction: column;
    gap: var(--wf-pgt-config-tab-groups-gap, var(--scale-size-20));
}



.wf-pgt-config-tab__empty {
    padding: var(--wf-pgt-config-tab-empty-padding, var(--scale-size-16));
    border-width: var(--wf-pgt-config-tab-empty-border-width, var(--scale-size-1));
    border-style: dashed;
    border-color: var(--wf-pgt-config-tab-empty-border-color, var(--color-border-primary-default));
    border-radius: var(--wf-pgt-config-tab-empty-border-radius, var(--border-radius-s));
    color: var(--wf-pgt-config-tab-empty-color, var(--color-text-secondary-default));
    font-size: var(--wf-pgt-config-tab-empty-font-size, var(--font-size-xs));
    text-align: center;
}
</style>
