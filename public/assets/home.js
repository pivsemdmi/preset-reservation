import { createApp } from './vue.esm-browser.prod.js';
import PresetCatalog from './components/PresetCatalog.js';

const app = createApp({
    components: { PresetCatalog },
});

app.config.compilerOptions.delimiters = ['[[', ']]'];
app.mount('#app');
