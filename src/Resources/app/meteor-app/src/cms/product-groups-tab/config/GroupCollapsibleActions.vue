<script setup lang="ts">
import { MtButton, MtIcon } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';

defineProps<{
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
    <div class="vi-pgt-group-actions">
        <MtButton
            variant="secondary"
            size="x-small"
            square
            :disabled="isFirst"
            :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveUp')"
            @click="emit('move-up')"
        >
            <MtIcon
                name="regular-chevron-up-s"
                size="var(--wf-group-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>

        <MtButton
            variant="secondary"
            size="x-small"
            square
            :disabled="isLast"
            :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.moveDown')"
            @click="emit('move-down')"
        >
            <MtIcon
                name="regular-chevron-down-s"
                size="var(--wf-group-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>

        <MtButton
            variant="critical"
            size="x-small"
            square
            :aria-label="t('viewsTheme.sw-cms.elements.productGroupsTab.config.actions.remove')"
            @click="emit('remove')"
        >
            <MtIcon
                name="regular-trash"
                size="var(--wf-group-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>
    </div>
</template>

<style scoped>
.vi-pgt-group-actions {
    display: flex;
    align-items: center;
    gap: var(--wf-group-actions-gap, var(--scale-size-8));
    flex-shrink: 0;
}
</style>
