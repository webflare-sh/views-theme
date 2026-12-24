import { onBeforeUnmount, ref, watch } from 'vue';
import { ui } from '@shopware-ag/meteor-admin-sdk';
import { isPublicImage } from './media.ts';

type MediaTab = 'upload' | 'library';

export function useMediaPicker(mediaId: () => string | null, update: (id: string | null) => void) {
    const opening = ref<MediaTab | null>(null);
    const error = ref<'invalidImage' | 'openFailed' | null>(null);
    let request = 0;

    // The SDK resolves open() when the dialog opens. Its selection callback can arrive much later.
    function reset(): void {
        request++;
        opening.value = null;
        error.value = null;
    }

    watch(mediaId, reset);
    onBeforeUnmount(reset);

    async function open(tab: MediaTab): Promise<void> {
        if (opening.value) {
            return;
        }
        const current = ++request;
        error.value = null;
        opening.value = tab;
        try {
            await ui.mediaModal.open({
                defaultTab: tab,
                entityContext: 'cms_page',
                allowMultiSelect: false,
                fileAccept: 'image/*',
                selectors: ['id', 'url', 'mimeType', 'private', 'mediaType.name'],
                callback: (selection) => {
                    if (current !== request) {
                        return;
                    }
                    reset();
                    if (!selection.length) {
                        return;
                    }
                    const [media] = selection;
                    if (selection.length !== 1 || !isPublicImage(media)) {
                        error.value = 'invalidImage';
                        return;
                    }
                    update(media.id);
                },
            });
        } catch {
            if (current === request) {
                reset();
                error.value = 'openFailed';
            }
        } finally {
            if (current === request) {
                opening.value = null;
            }
        }
    }

    function remove(): void {
        reset();
        if (mediaId()) {
            update(null);
        }
    }

    return { open, remove, opening, error };
}
