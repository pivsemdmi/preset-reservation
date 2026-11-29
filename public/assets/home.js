Vue.createApp({
    compilerOptions: { delimiters: ['[[', ']]'] },
    data() {
        return {
            presets: [],
            requestId: 0,
            error: '',
        };
    },
    mounted() {
        this.fetchResponse();
    },
    methods: {
        async fetchResponse() {
            const requestId = ++this.requestId;
            this.error = '';

            try {
                const response = await fetch('/api/presets');

                if (!response.ok) {
                    throw new Error('Preset request failed.');
                }

                const payload = await response.json();

                // Keep a slow response from overwriting the latest catalog results.
                if (requestId !== this.requestId) {
                    return;
                }

                this.presets = payload.data;
            } catch {
                if (requestId === this.requestId) {
                    this.error = 'Could not load presets.';
                }
            }
        },
        formatPrice(kopecks) {
            const price = BigInt(kopecks);

            return `${price / 100n},${(price % 100n).toString().padStart(2, '0')} ₽`;
        },
    },
}).mount('#app');
