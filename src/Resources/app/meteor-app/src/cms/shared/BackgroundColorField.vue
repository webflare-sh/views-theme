<script setup lang="ts">
import { MtButton } from '@shopware-ag/meteor-component-library';
import MtColorpicker from '@shopware-ag/meteor-component-library/MtColorpicker';

defineProps<{
    label: string;
    helpText: string;
    resetLabel: string;
}>();

const color = defineModel<string>({ required: true });
</script>

<template>
    <div class="wf-stack wf-background-color-field">
        <MtColorpicker
            :model-value="color"
            :label="label"
            :help-text="helpText"
            color-output="hex"
            :alpha="false"
            class="wf-field"
            @update:model-value="color = $event ?? ''"
        />
        <MtButton v-if="color" variant="tertiary" size="small" @click="color = ''">
            {{ resetLabel }}
        </MtButton>
    </div>
</template>

<style scoped>
.wf-background-color-field {
    --wf-stack-gap: var(--wf-background-color-field-gap, var(--scale-size-8));
}
</style>
