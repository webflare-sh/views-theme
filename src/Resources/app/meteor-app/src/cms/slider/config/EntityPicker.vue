<script setup lang="ts">
import { MtEntitySelect } from '@shopware-ag/meteor-component-library';
import { t } from '../../../i18n';
import type { EntityType } from '../types';
import { useTargetAvailability } from '../useTargetAvailability';

const props = defineProps<{ entity: EntityType }>();
const targetId = defineModel<string | null>({ required: true });
const { unavailable } = useTargetAvailability(props.entity, targetId);
</script>

<template>
    <MtEntitySelect
        v-model="targetId"
        :entity="entity"
        :label="t('viewsTheme.sw-cms.elements.slider.config.' + entity)"
        :label-property="['translated.name', 'name']"
        :enable-multi-selection="false"
        class="wf-field"
    />
    <span v-if="unavailable" role="alert">{{ t('viewsTheme.sw-cms.elements.slider.config.unavailable') }}</span>
</template>
