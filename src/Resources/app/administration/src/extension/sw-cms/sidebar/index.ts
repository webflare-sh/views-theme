import template from './sw-cms-sidebar.html.twig';

type SectionViewport = 'mobile' | 'tablet' | 'desktop';
type SectionSpacingKey = 'gap' | 'paddingX' | 'paddingY';
type SectionSpacingValue = number | string | null;
type SectionTheme = 'default' | 'light' | 'dark' | 'primary' | 'secondary';

interface SelectOption {
    value: SectionTheme;
    label: string;
}

const SECTION_THEMES: readonly SectionTheme[] = ['default', 'light', 'dark', 'primary', 'secondary'];

const SMALLER_VIEWPORTS: Record<SectionViewport, SectionViewport[]> = {
    mobile: [],
    tablet: ['mobile'],
    desktop: ['tablet', 'mobile'],
};

interface SectionCustomFields {
    viewsTheme?: {
        layout?: {
            gap?: Partial<Record<SectionViewport, SectionSpacingValue>>;
            paddingX?: Partial<Record<SectionViewport, SectionSpacingValue>>;
            paddingY?: Partial<Record<SectionViewport, SectionSpacingValue>>;
            theme?: SectionTheme;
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
        sectionViewport(): SectionViewport {
            switch ((this as unknown as { currentDeviceView?: string }).currentDeviceView) {
                case 'mobile':
                    return 'mobile';
                case 'tablet-landscape':
                    return 'tablet';
                default:
                    return 'desktop';
            }
        },

        sectionTheme(): SectionTheme {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;
            const theme = section?.customFields?.viewsTheme?.layout?.theme;

            return theme && SECTION_THEMES.includes(theme) ? theme : 'default';
        },

        sectionThemeOptions(): SelectOption[] {
            return SECTION_THEMES.map((value) => ({
                value,
                label: this.$t(`viewsTheme.sw-cms.sections.layout.themeOptions.${value}`),
            }));
        },
    },

    methods: {
        getSectionSpacing(key: SectionSpacingKey, viewport: SectionViewport): SectionSpacingValue {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;

            return section?.customFields?.viewsTheme?.layout?.[key]?.[viewport] ?? null;
        },

        getSectionSpacingPlaceholder(key: SectionSpacingKey): string {
            const viewport: SectionViewport = this.sectionViewport;
            const inherited = SMALLER_VIEWPORTS[viewport]
                .map((item: SectionViewport) => this.getSectionSpacing(key, item))
                .find((value: SectionSpacingValue) => value !== null && value !== '');

            return inherited === undefined ? '' : String(inherited);
        },

        getSectionSpacingLabel(key: SectionSpacingKey): string {
            return `${this.$t(`viewsTheme.sw-cms.sections.layout.${key}`)} – ${this.$t(
                `viewsTheme.sw-cms.sections.layout.${this.sectionViewport}`,
            )}`;
        },

        onSectionSpacingChange(key: SectionSpacingKey, viewport: SectionViewport, value: SectionSpacingValue): void {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;
            if (!section) {
                return;
            }

            const customFields: SectionCustomFields = section.customFields ?? {};
            const viewsTheme = customFields.viewsTheme ?? {};
            const layout = viewsTheme.layout ?? {};
            const spacing = layout[key] ?? {};

            section.customFields = {
                ...customFields,
                viewsTheme: {
                    ...viewsTheme,
                    layout: {
                        ...layout,
                        [key]: {
                            ...spacing,
                            [viewport]: value === '' ? null : value,
                        },
                    },
                },
            };
        },

        onSectionThemeChange(value: SectionTheme | null): void {
            const section = (this as unknown as { selectedSection?: SidebarSection | null }).selectedSection;
            if (!section) {
                return;
            }

            const theme: SectionTheme = value && SECTION_THEMES.includes(value) ? value : 'default';
            const customFields: SectionCustomFields = section.customFields ?? {};
            const viewsTheme = customFields.viewsTheme ?? {};
            const layout = viewsTheme.layout ?? {};

            section.customFields = {
                ...customFields,
                viewsTheme: {
                    ...viewsTheme,
                    layout: {
                        ...layout,
                        theme,
                    },
                },
            };
        },
    },
});
