Vue.createApp({
    compilerOptions: { delimiters: ['[[', ']]'] },
    data() {
        return { presets: [] };
    },
    mounted() {
        this.fetchResponse();
    },
    methods: {
        async fetchResponse() {
            const response = await fetch('/api/presets');
            const payload = await response.json();

            this.presets = payload.data;
        },
        formatPrice(kopecks) {
            const price = BigInt(kopecks);

            return `${price / 100n},${(price % 100n).toString().padStart(2, '0')} ₽`;
        },
    },
}).mount('#app');
