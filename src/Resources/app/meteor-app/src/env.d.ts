declare module '*.vue' {
    import type { DefineComponent } from 'vue';
    // eslint-disable-next-line @typescript-eslint/no-empty-object-type, @typescript-eslint/no-explicit-any
    const component: DefineComponent<{}, {}, any>;
    export default component;
}

declare global {
    namespace EntitySchema {
        interface Entities {
            product_stream: {
                id: string;
                name?: string;
                internal?: boolean;
                translated?: {
                    name?: string;
                };
            };
            category: {
                id: string;
                name?: string;
                type?: string;
                breadcrumb?: string[];
                translated?: {
                    name?: string;
                };
            };
        }
    }
}

export {};
