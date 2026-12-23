import { computed, onScopeDispose, ref, watch } from 'vue';
import { data } from '@shopware-ag/meteor-admin-sdk';
import type { EntityType } from './types';

const PAGE_SIZE = 25;

function option(entity: EntitySchema.Entities[EntityType]) {
    const name = entity.translated?.name || entity.name || entity.id;
    let label = name;
    if ('breadcrumb' in entity) {
        label = (entity.translated?.breadcrumb ?? entity.breadcrumb)?.join(' / ') || name;
    } else if ('productNumber' in entity && entity.productNumber) {
        label = name + ' · ' + entity.productNumber;
    }
    return { value: entity.id, label };
}

type Option = ReturnType<typeof option>;

export function useEntitySearch(type: EntityType, selectedId: () => string | null) {
    const repository = data.repository(type);
    const term = ref('');
    const results = ref<Option[]>([]);
    const selected = ref<Option | null>(null);
    const unavailable = ref(false);
    const failed = ref(false);
    const loading = ref(false);
    const hasMore = ref(false);
    let page = 0;
    let sequence = 0;
    let timer: ReturnType<typeof setTimeout>;

    const options = computed(() => {
        const current = selected.value;
        return current && !results.value.some(row => row.value === current.value)
            ? [current, ...results.value]
            : results.value;
    });

    watch(selectedId, async (id, _, onCleanup) => {
        unavailable.value = false;
        selected.value = results.value.find(row => row.value === id) ?? null;
        if (!id || selected.value) {
            return;
        }
        let cancelled = false;
        onCleanup(() => { cancelled = true; });
        const entity = await repository.get(id).catch(() => null);
        if (!cancelled) {
            selected.value = entity && !('type' in entity && entity.type === 'folder') ? option(entity) : null;
            unavailable.value = !selected.value;
        }
    }, { immediate: true });

    async function load(): Promise<void> {
        const request = ++sequence;
        loading.value = true;
        failed.value = false;
        const criteria = new data.Classes.Criteria(page + 1, PAGE_SIZE);
        criteria.setTotalCountMode(1);
        if (term.value.trim()) {
            criteria.setTerm(term.value.trim());
        }
        if (type === 'category') {
            criteria.addFilter(data.Classes.Criteria.equalsAny('type', ['page', 'link']));
        }
        criteria.addSorting(data.Classes.Criteria.sort('name', 'ASC'));
        criteria.addSorting(data.Classes.Criteria.sort('id', 'ASC'));

        const result = await repository.search(criteria).catch(() => null);
        if (request !== sequence) {
            return;
        }
        loading.value = false;
        if (!result) {
            failed.value = true;
            return;
        }
        page++;
        const unique = new Map(results.value.map(row => [row.value, row]));
        result.forEach(entity => unique.set(entity.id, option(entity)));
        results.value = [...unique.values()];
        hasMore.value = result.total === null ? result.length === PAGE_SIZE : page * PAGE_SIZE < result.total;
    }

    watch(term, () => {
        clearTimeout(timer);
        sequence++;
        page = 0;
        results.value = [];
        hasMore.value = false;
        failed.value = false;
        loading.value = true;
        timer = setTimeout(load, 300);
    });
    onScopeDispose(() => {
        clearTimeout(timer);
        sequence++;
    });
    void load();

    return { term, options, results, loading, failed, unavailable, hasMore, load };
}
