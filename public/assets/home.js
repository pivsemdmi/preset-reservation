Vue.createApp({
    compilerOptions: { delimiters: ['[[', ']]'] },
    data() {
        return {
            presets: [],
            meta: { page: 1, per_page: 10, total: 0, total_pages: 0 },
            status: '',
            sort: 'total_price',
            direction: 'asc',
            requestId: 0,
            error: '',
        };
    },
    mounted() {
        this.fetchResponse();
    },
    methods: {
        async fetchResponse(page = this.meta.page) {
            const requestId = ++this.requestId;
            this.error = '';

            try {
                const query = new URLSearchParams({
                    page,
                    per_page: this.meta.per_page,
                    sort: this.sort,
                    direction: this.direction,
                });

                if (this.status) {
                    query.set('status', this.status);
                }

                const response = await fetch(`/api/presets?${query}`);

                if (!response.ok) {
                    throw new Error('Preset request failed.');
                }

                const payload = await response.json();

                // Keep a slow response from overwriting the latest catalog results.
                if (requestId !== this.requestId) {
                    return;
                }

                this.presets = payload.data;
                this.meta = payload.meta;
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
