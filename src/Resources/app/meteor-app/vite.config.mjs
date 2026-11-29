import { createRequire } from 'node:module';
import path from 'node:path';

const requireFromAdmin = createRequire(path.join(process.cwd(), 'package.json'));
const vuePlugin = requireFromAdmin('@vitejs/plugin-vue');
const vue = vuePlugin.default ?? vuePlugin;

export default {
    plugins: [vue()],
};
