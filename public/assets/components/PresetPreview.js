import { fetchPreset } from '../api/presets.js';
import { formatPrice } from '../utils/formatPrice.js';

export default {
    template: '#preset-preview-template',

    props: {
        presetId: {
            type: Number,
            default: null,
        },
    },

    emits: ['close'],

    data() {
        return {
            presetPreview: null,
            presetPreviewError: '',
            loadPresetRequestId: 0,
        };
    },

    watch: {
        presetId: {
            immediate: true,
            handler(presetId) {
                this.resetAll();

                if (presetId !== null) {
                    this.loadPreview();
                }
            },
        },
    },

    methods: {
        resetAll() {
            this.loadPresetRequestId++;
            this.presetPreview = null;
            this.presetPreviewError = '';
        },

        async loadPreview() {
            const presetId = this.presetId;
            const loadPresetRequestId = ++this.loadPresetRequestId;
            const isRotten = () => presetId !== this.presetId || loadPresetRequestId !== this.loadPresetRequestId;

            this.presetPreviewError = '';

            try {
                const response = await fetchPreset(presetId);

                switch (response.status) {
                    case 200: {
                        const payload = await response.json();
                        if (isRotten()) return;

                        return this.presetPreview = payload.data;
                    }

                    default: throw new Error();
                }
            } catch {
                if (isRotten()) return;
                this.presetPreviewError = 'Could not load preset products.';
            }
        },

        formatPrice,
    },
};
