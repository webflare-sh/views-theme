declare module '*.vue' {
    import type { DefineComponent } from 'vue';
    // eslint-disable-next-line @typescript-eslint/no-empty-object-type, @typescript-eslint/no-explicit-any
    const component: DefineComponent<{}, {}, any>;
    export default component;
}

declare global {
    namespace EntitySchema {
        interface Entities {
            media: {
                id: string;
                url?: string;
                mimeType?: string | null;
                private?: boolean;
                mediaType?: { name?: string } | null;
            };
            product: {
                id: string;
                name?: string | null;
                productNumber?: string;
                active?: boolean | null;
                parentId?: string | null;
                translated?: { name?: string | null };
            };
            landing_page: {
                id: string;
                name?: string | null;
                active?: boolean;
                cmsPageId?: string | null;
                translated?: { name?: string | null; url?: string | null };
            };
            product_stream: {
                id: string;
                name?: string;
                description?: string;
                internal?: boolean;
                invalid?: boolean;
                translated?: {
                    name?: string;
                    description?: string;
                };
            };
            category: {
                id: string;
                name?: string;
                type?: string;
                active?: boolean;
                visible?: boolean;
                breadcrumb?: string[];
                media?: {
                    id: string;
                    url?: string;
                    thumbnails?: Array<{
                        url?: string;
                        width?: number;
                    }>;
                } | null;
                translated?: {
                    name?: string;
                    breadcrumb?: string[];
                };
            };
        }
    }
}

export {};
