import { ref, watch, type Ref } from 'vue';
import { data } from '@shopware-ag/meteor-admin-sdk';
import type { EntityType } from './types';

export function useTargetAvailability(type: EntityType, targetId: Ref<string | null>) {
    const unavailable = ref(false);

    watch(targetId, async (id, _, onCleanup) => {
        unavailable.value = false;
        if (!id) {
            return;
        }

        let cancelled = false;
        onCleanup(() => { cancelled = true; });
        const target = await data.repository(type).get(id).catch(() => null);
        if (!cancelled) {
            unavailable.value = !target || ('type' in target && target.type === 'folder');
        }
    }, { immediate: true });

    return { unavailable };
}
