<script setup lang="ts">
import { MtButton, MtIcon } from '@shopware-ag/meteor-component-library';

defineProps<{
    moveUpLabel: string;
    moveDownLabel: string;
    removeLabel: string;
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
    <div class="wf-row wf-collapsible-actions">
        <MtButton
            variant="secondary"
            size="x-small"
            square
            :disabled="isFirst"
            :aria-label="moveUpLabel"
            @click="emit('move-up')"
        >
            <MtIcon
                name="regular-chevron-up-s"
                size="var(--wf-collapsible-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>

        <MtButton
            variant="secondary"
            size="x-small"
            square
            :disabled="isLast"
            :aria-label="moveDownLabel"
            @click="emit('move-down')"
        >
            <MtIcon
                name="regular-chevron-down-s"
                size="var(--wf-collapsible-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>

        <MtButton
            variant="critical"
            size="x-small"
            square
            :aria-label="removeLabel"
            @click="emit('remove')"
        >
            <MtIcon
                name="regular-trash"
                size="var(--wf-collapsible-actions-icon-size, var(--scale-size-10))"
            />
        </MtButton>
    </div>
</template>

<style scoped>
.wf-collapsible-actions {
    --wf-row-gap: var(--wf-collapsible-actions-gap, var(--scale-size-8));
    flex-shrink: 0;
}
</style>
