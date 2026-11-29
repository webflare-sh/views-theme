import template from './sw-cms-sidebar.html.twig';

type SectionGapViewport = 'mobile' | 'tablet' | 'desktop';
type SectionGapValue = number | string | null;

interface SectionCustomFields {
    viewsTheme?: {
        layout?: {
            gap?: Partial<Record<SectionGapViewport, SectionGapValue>>;
        };
        [key: string]: unknown;
    };
    [key: string]: unknown;
}

interface SidebarSection {
    customFields?: SectionCustomFields | null;
}

const { Component } = Shopware;

Component.override('sw-cms-sidebar', {
    template,

    computed: {
        sectionGapViewport(): SectionGapViewport {
            switch ((this as unknown as { currentDeviceView?: string }).currentDeviceView) {
                case 'mobile':
                    return 'mobile';
                case 'tablet-landscape':
                    return 'tablet';
                default:
                    return 'desktop';
            }
        },

        sectionGapPlaceholder(): string {
            const smaller: Record<SectionGapViewport, SectionGapViewport[]> = {
                mobile: [],
                tablet: ['mobile'],
                desktop: ['tablet', 'mobile'],
            };

            const viewport: SectionGapViewport = this.sectionGapViewport;
            const inherited = smaller[viewport]
                .map((item: SectionGapViewport) => this.getSectionGap(item))
                .find((value: SectionGapValue) => value !== null && value !== '');

            return inherited === undefined ? '' : String(inherited);
        },

        sectionGapLabel(): string {
            return `${this.$t('viewsTheme.sw-cms.sections.layout.gap')} – ${this.$t(
                `viewsTheme.sw-cms.sections.layout.${this.sectionGapViewport}`,
            )}`;
        },
    },

    methods: {
        getSectionGap(viewport: SectionGapViewport): SectionGapValue {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;

            return section?.customFields?.viewsTheme?.layout?.gap?.[viewport] ?? null;
        },

        onSectionGapChange(viewport: SectionGapViewport, value: SectionGapValue): void {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;
            if (!section) {
                return;
            }

            const customFields: SectionCustomFields = section.customFields ?? {};
            const viewsTheme = customFields.viewsTheme ?? {};
            const layout = viewsTheme.layout ?? {};
            const gap = layout.gap ?? {};

            section.customFields = {
                ...customFields,
                viewsTheme: {
                    ...viewsTheme,
                    layout: {
                        ...layout,
                        gap: {
                            ...gap,
                            [viewport]: value === '' ? null : value,
                        },
                    },
                },
            };
        },
    },
});
