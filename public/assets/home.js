Vue.createApp({
    compilerOptions: { delimiters: ['[[', ']]'] },
    data() {
        return {
            presets: [],
            requestId: 0,
        };
    },
    mounted() {
        this.fetchResponse();
    },
    methods: {
        async fetchResponse() {
            const requestId = ++this.requestId;

            const response = await fetch('/api/presets');

            const payload = await response.json();

            // Keep a slow response from overwriting the latest catalog results.
            if (requestId !== this.requestId) {
                return;
            }

            this.presets = payload.data;
        },
        formatPrice(kopecks) {
            const price = BigInt(kopecks);

            return `${price / 100n},${(price % 100n).toString().padStart(2, '0')} ₽`;
        },
    },
}).mount('#app');
