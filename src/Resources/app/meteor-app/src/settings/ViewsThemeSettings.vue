<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { data, notification } from '@shopware-ag/meteor-admin-sdk';
import {
    MtButton,
    MtCard,
    MtLoader,
    MtNumberField,
    MtSelect,
    MtSwitch,
    MtTextField,
} from '@shopware-ag/meteor-component-library';
import { ALL_FIELDS, CONFIG_DOMAIN, SETTINGS_CARDS, type ConfigFieldSchema } from './schema';
import { t } from '../i18n';

const ALL_SALES_CHANNELS = '__all__';

interface StoredRecord {
    id: string;
    value: string | boolean | number | null;
}

interface SalesChannelOption {
    id: string;
    value: string;
    label: string;
}

const isLoading = ref(true);
const isSaving = ref(false);
const selectedSalesChannel = ref<string>(ALL_SALES_CHANNELS);
const salesChannels = ref<SalesChannelOption[]>([]);

/** Map key: `${salesChannelId ?? ALL_SALES_CHANNELS}::${configKey}` */
const storedRecords = ref<Record<string, StoredRecord>>({});
const draftValues = ref<Record<string, string | boolean | number | null | undefined>>({});

const systemConfigRepo = data.repository('system_config');
const salesChannelRepo = data.repository('sales_channel');

const salesChannelOptions = computed<SalesChannelOption[]>(() => [
    {
        id: ALL_SALES_CHANNELS,
        value: ALL_SALES_CHANNELS,
        label: t('viewsTheme.settings.allSalesChannels'),
    },
    ...salesChannels.value,
]);

const isChannelScope = computed(() => selectedSalesChannel.value !== ALL_SALES_CHANNELS);

function scopeKey(channelId: string, configKey: string): string {
    return `${channelId}::${configKey}`;
}

function coerceValue(field: ConfigFieldSchema, raw: unknown): string | boolean | number {
    if (field.type === 'bool') {
        return Boolean(raw);
    }

    if (field.type === 'int') {
        const parsed = typeof raw === 'number' ? raw : Number(raw);
        return Number.isFinite(parsed) ? Math.trunc(parsed) : (field.defaultValue as number);
    }

    return raw === null || raw === undefined ? '' : String(raw);
}

function getInheritedValue(field: ConfigFieldSchema): string | boolean | number {
    const globalKey = scopeKey(ALL_SALES_CHANNELS, field.key);
    const globalDraft = draftValues.value[globalKey];

    if (globalDraft !== undefined && globalDraft !== null) {
        return coerceValue(field, globalDraft);
    }

    return field.defaultValue;
}

function isFieldInherited(field: ConfigFieldSchema): boolean {
    if (!isChannelScope.value) {
        return false;
    }

    const currentKey = scopeKey(selectedSalesChannel.value, field.key);
    return draftValues.value[currentKey] === undefined;
}

function getFieldValue(field: ConfigFieldSchema): string | boolean | number {
    const currentKey = scopeKey(selectedSalesChannel.value, field.key);
    const current = draftValues.value[currentKey];

    if (current !== undefined && current !== null) {
        return coerceValue(field, current);
    }

    return getInheritedValue(field);
}

function setFieldValue(field: ConfigFieldSchema, value: string | boolean | number | null | undefined): void {
    const currentKey = scopeKey(selectedSalesChannel.value, field.key);
    draftValues.value[currentKey] = value === null || value === undefined ? field.defaultValue : value;
}

function toggleInheritance(field: ConfigFieldSchema): void {
    if (!isChannelScope.value) {
        return;
    }

    const currentKey = scopeKey(selectedSalesChannel.value, field.key);
    if (isFieldInherited(field)) {
        draftValues.value[currentKey] = getInheritedValue(field);
    } else {
        delete draftValues.value[currentKey];
    }
}

async function loadAll(): Promise<void> {
    isLoading.value = true;
    try {
        const scCriteria = new data.Classes.Criteria(1, 200);
        scCriteria.addSorting(data.Classes.Criteria.sort('name', 'ASC'));
        const scResult = await salesChannelRepo.search(scCriteria);

        const options: SalesChannelOption[] = [];
        scResult?.forEach((channel) => {
            options.push({
                id: channel.id,
                value: channel.id,
                label: channel.translated?.name || channel.name || channel.id,
            });
        });
        salesChannels.value = options;

        const cfgCriteria = new data.Classes.Criteria(1, 500);
        cfgCriteria.addFilter(data.Classes.Criteria.prefix('configurationKey', CONFIG_DOMAIN));
        const cfgResult = await systemConfigRepo.search(cfgCriteria);

        const nextStored: Record<string, StoredRecord> = {};
        const nextDraft: Record<string, string | boolean | number | null | undefined> = {};

        cfgResult?.forEach((entry) => {
            const channelId = entry.salesChannelId ?? ALL_SALES_CHANNELS;
            const key = scopeKey(channelId, entry.configurationKey);
            const val = entry.configurationValue as string | boolean | number | null;
            nextStored[key] = { id: entry.id, value: val };
            nextDraft[key] = val;
        });

        storedRecords.value = nextStored;
        draftValues.value = nextDraft;
    } catch (error: unknown) {
        void notification.dispatch({
            title: t('viewsTheme.settings.loadError'),
            message: error instanceof Error ? error.message : String(error),
            variant: 'error',
        });
    } finally {
        isLoading.value = false;
    }
}

async function onSave(): Promise<void> {
    if (isSaving.value) {
        return;
    }

    isSaving.value = true;
    try {
        const channelId = selectedSalesChannel.value;
        const targetSalesChannelId = channelId === ALL_SALES_CHANNELS ? null : channelId;

        for (const field of ALL_FIELDS) {
            const key = scopeKey(channelId, field.key);
            const existing = storedRecords.value[key];
            const draft = draftValues.value[key];

            if (isChannelScope.value && draft === undefined) {
                if (existing) {
                    await systemConfigRepo.delete(existing.id);
                    delete storedRecords.value[key];
                }
                continue;
            }

            const valueToPersist = draft === undefined ? field.defaultValue : coerceValue(field, draft);

            if (existing) {
                if (existing.value === valueToPersist) {
                    continue;
                }

                const entity = await systemConfigRepo.get(existing.id);
                if (entity) {
                    entity.configurationValue = valueToPersist;
                    await systemConfigRepo.save(entity);
                    storedRecords.value[key] = { id: existing.id, value: valueToPersist };
                }
            } else {
                const entity = await systemConfigRepo.create();
                if (entity) {
                    entity.configurationKey = field.key;
                    entity.configurationValue = valueToPersist;
                    entity.salesChannelId = targetSalesChannelId;
                    await systemConfigRepo.save(entity);
                    storedRecords.value[key] = { id: entity.id, value: valueToPersist };
                }
            }
        }

        void notification.dispatch({
            title: t('viewsTheme.settings.title'),
            message: t('viewsTheme.settings.saveSuccess'),
            variant: 'success',
        });
    } catch (error: unknown) {
        void notification.dispatch({
            title: t('viewsTheme.settings.saveError'),
            message: error instanceof Error ? error.message : String(error),
            variant: 'error',
        });
    } finally {
        isSaving.value = false;
    }
}

onMounted(() => {
    void loadAll();
});
</script>

<template>
    <div class="vi-meteor-settings">
        <div class="vi-meteor-settings__container">
            <div class="vi-meteor-settings__toolbar">
                <div class="vi-meteor-settings__channel-select">
                    <MtSelect
                        v-model="selectedSalesChannel"
                        :label="t('viewsTheme.settings.salesChannel')"
                        :options="salesChannelOptions"
                        :hide-clearable-button="true"
                        :disabled="isLoading || isSaving"
                    />
                </div>

                <MtButton
                    variant="primary"
                    :is-loading="isSaving"
                    :disabled="isLoading || isSaving"
                    @click="onSave"
                >
                    {{ t('viewsTheme.settings.save') }}
                </MtButton>
            </div>

            <div
                v-if="isLoading"
                class="vi-meteor-settings__loader"
            >
                <MtLoader />
            </div>

            <template v-else>
                <MtCard
                    v-for="card in SETTINGS_CARDS"
                    :key="card.id"
                    :title="t(card.titleKey)"
                    :position-identifier="`views-theme-settings-${card.id}`"
                >
                    <div class="vi-meteor-settings__fields">
                        <div
                            v-for="field in card.fields"
                            :key="field.key"
                            class="vi-meteor-settings__field"
                        >
                            <MtTextField
                                v-if="field.type === 'text'"
                                :model-value="String(getFieldValue(field))"
                                :label="t(field.labelKey)"
                                :disabled="isFieldInherited(field)"
                                :is-inheritance-field="isChannelScope"
                                :is-inherited="isFieldInherited(field)"
                                @update:model-value="setFieldValue(field, $event)"
                                @inheritance-restore="toggleInheritance(field)"
                                @inheritance-remove="toggleInheritance(field)"
                            />

                            <MtNumberField
                                v-else-if="field.type === 'int'"
                                :model-value="Number(getFieldValue(field))"
                                :label="t(field.labelKey)"
                                number-type="int"
                                :min="field.min"
                                :max="field.max"
                                :disabled="isFieldInherited(field)"
                                :is-inheritance-field="isChannelScope"
                                :is-inherited="isFieldInherited(field)"
                                @update:model-value="setFieldValue(field, $event)"
                                @inheritance-restore="toggleInheritance(field)"
                                @inheritance-remove="toggleInheritance(field)"
                            />

                            <MtSwitch
                                v-else
                                :model-value="Boolean(getFieldValue(field))"
                                :label="t(field.labelKey)"
                                :disabled="isFieldInherited(field)"
                                :is-inheritance-field="isChannelScope"
                                :is-inherited="isFieldInherited(field)"
                                bordered
                                @update:model-value="setFieldValue(field, $event)"
                                @inheritance-restore="toggleInheritance(field)"
                                @inheritance-remove="toggleInheritance(field)"
                            />
                        </div>
                    </div>
                </MtCard>
            </template>
        </div>
    </div>
</template>

<style scoped>
.vi-meteor-settings {
    min-height: 100%;
    padding: 24px 32px 48px;
    background-color: var(--color-background-tertiary-default);
}

.vi-meteor-settings__container {
    max-width: 960px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.vi-meteor-settings__toolbar {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
}

.vi-meteor-settings__channel-select {
    min-width: 280px;
    flex: 1;
    max-width: 420px;
}

.vi-meteor-settings__loader {
    display: flex;
    justify-content: center;
    padding: 48px 0;
}

.vi-meteor-settings__fields {
    display: flex;
    flex-direction: column;
    gap: 16px;
}
</style>
