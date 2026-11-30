<script setup lang="ts">
import { MtButton, MtIcon } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';

defineProps<{
    label: string;
    isFirst: boolean;
    isLast: boolean;
}>();

const emit = defineEmits<{
    'move-up': [];
    'move-down': [];
    remove: [];
}>();
</script>

<template>
    <div class="wf-surface wf-row wf-co-category-item">
        <span class="wf-co-category-item__label">
            {{ label }}
        </span>

        <div class="wf-row wf-co-category-item__actions">
            <MtButton
                variant="secondary"
                size="x-small"
                square
                :disabled="isFirst"
                :aria-label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.actions.moveUp')"
                @click="emit('move-up')"
            >
                <MtIcon
                    name="regular-chevron-up-s"
                    size="var(--wf-category-item-icon-size, var(--scale-size-10))"
                />
            </MtButton>

            <MtButton
                variant="secondary"
                size="x-small"
                square
                :disabled="isLast"
                :aria-label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.actions.moveDown')"
                @click="emit('move-down')"
            >
                <MtIcon
                    name="regular-chevron-down-s"
                    size="var(--wf-category-item-icon-size, var(--scale-size-10))"
                />
            </MtButton>

            <MtButton
                variant="critical"
                size="x-small"
                square
                :aria-label="t('viewsTheme.sw-cms.elements.categoriesOverview.config.actions.remove')"
                @click="emit('remove')"
            >
                <MtIcon
                    name="regular-trash"
                    size="var(--wf-category-item-icon-size, var(--scale-size-10))"
                />
            </MtButton>
        </div>
    </div>
</template>

<style scoped>
.wf-co-category-item {
    --wf-row-gap: var(--wf-category-item-gap, var(--scale-size-8));
    justify-content: space-between;
    padding-block: var(--wf-category-item-padding-block, var(--scale-size-8));
    padding-inline: var(--wf-category-item-padding-inline, var(--scale-size-12));
}

.wf-co-category-item__label {
    min-width: var(--wf-category-item-label-min-width, var(--scale-size-0));
    font-size: var(--wf-category-item-label-font-size, var(--font-size-xs));
    font-weight: var(--wf-category-item-label-font-weight, var(--font-weight-semibold));
    color: var(--wf-category-item-label-color, var(--color-text-primary-default));
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.wf-co-category-item__actions {
    --wf-row-gap: var(--wf-category-item-actions-gap, var(--scale-size-8));
    flex-shrink: 0;
}
</style>
