import { createApp } from './vue.esm-browser.prod.js';
import PresetCatalog from './components/PresetCatalog.js';
import PresetPreview from './components/PresetPreview.js';

const app = createApp({
    components: {
        PresetCatalog,
        PresetPreview,
    },

    data() {
        return {
            apiToken: '',
            previewPresetId: null,
        };
    },
    methods: {
        loadCatalog(event) {
            const token = new FormData(event.currentTarget).get('token').trim();

            if (token && token === this.apiToken) {
                this.refreshCatalog();
                return;
            }

            this.closePreview();
            this.apiToken = token;
        },

        refreshCatalog() {
            this.$refs.catalog.refreshCatalog();
        },
        previewPreset(presetId) {
            this.previewPresetId = presetId;
        },
        closePreview() {
            this.previewPresetId = null;
        },
    },
});

app.config.compilerOptions.delimiters = ['[[', ']]'];
app.mount('#app');
