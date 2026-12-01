import { fetchPreset, reservePreset } from '../api/presets.js';
import { formatPrice } from '../utils/formatPrice.js';

export default {
    template: '#preset-preview-template',

    props: {
        apiToken: {
            type: String,
            required: true,
        },

        presetId: {
            type: Number,
            default: null,
        },
    },

    emits: ['close', 'reserved'],

    data() {
        return {
            presetPreview: null,
            presetPreviewError: '',
            presetReservationMessage: '',
            presetReservationError: '',
            isPresetLoading: false,
            isPresetReserving: false,
            loadPresetRequestId: 0,
            reservePresetRequestId: 0,
        };
    },

    watch: {
        presetId: {
            handler(presetId) {
                this.resetAll();

                if (presetId !== null) {
                    this.$refs.modal.showModal();
                    this.loadPreview();
                }
            },
        },
    },

    methods: {
        resetAll() {
            this.loadPresetRequestId++;
            this.reservePresetRequestId++;
            this.isPresetLoading = false;
            this.isPresetReserving = false;
            this.presetPreview = null;
            this.presetPreviewError = '';
            this.presetReservationMessage = '';
            this.presetReservationError = '';
        },

        async loadPreview() {
            if (this.isPresetLoading) return;
            this.isPresetLoading = true;

            const presetId = this.presetId;
            const loadPresetRequestId = ++this.loadPresetRequestId;
            const isRotten = () => presetId !== this.presetId || loadPresetRequestId !== this.loadPresetRequestId;

            this.presetPreviewError = '';

            try {
                const response = await fetchPreset(presetId, this.apiToken);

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
            } finally {
                if (isRotten()) return;
                this.isPresetLoading = false;
            }
        },

        async reservePreset() {
            if (this.isPresetReserving) return;
            this.isPresetReserving = true;

            const presetId = this.presetId;
            const reservePresetRequestId = ++this.reservePresetRequestId;
            const isRotten = () => presetId !== this.presetId || reservePresetRequestId !== this.reservePresetRequestId;

            this.presetReservationMessage = '';
            this.presetReservationError = '';

            try {
                const response = await reservePreset(presetId, this.apiToken);
                if (isRotten()) return;

                switch (response.status) {
                    case 200: {
                        await this.loadPreview();
                        if (isRotten()) return;

                        this.$emit('reserved');

                        return this.presetReservationMessage = 'Preset reserved.';
                    }

                    case 409: {
                        await this.loadPreview();
                        if (isRotten()) return;

                        this.$emit('reserved');

                        return this.presetReservationError = 'Another customer reserved this preset first.';
                    }

                    default: throw new Error();
                }
            } catch {
                if (isRotten()) return;
                this.presetReservationError = 'Could not reserve this preset. Try again.';
            } finally {
                if (isRotten()) return;
                this.isPresetReserving = false;
            }
        },

        formatPrice,
    },
};
