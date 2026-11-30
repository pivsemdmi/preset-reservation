import { createApp } from './vue.esm-browser.prod.js';

const app = createApp({
    data() {
        return {
            catalogPresets: [],
            catalogFilter: {
                status: '',
            },
            catalogSort: {
                by: 'total_price',
                dir: 'asc',
            },
            catalogPagination: {
                page: 1,
                perPage: 10,
                total: 0,
                totalPages: 0,
            },
            catalogError: '',
            loadCatalogRequestId: 0,
        };
    },
    mounted() {
        this.loadCatalog();
    },
    methods: {
        async loadCatalog(page = this.catalogPagination.page) {
            const loadCatalogRequestId = ++this.loadCatalogRequestId;
            this.catalogError = '';

            try {
                const query = new URLSearchParams({
                    page,
                    per_page: this.catalogPagination.perPage,
                    sort: this.catalogSort.by,
                    direction: this.catalogSort.dir,
                });

                if (this.catalogFilter.status) {
                    query.set('status', this.catalogFilter.status);
                }

                const response = await fetch(`/api/presets?${query}`);

                if (!response.ok) {
                    throw new Error('Preset request failed.');
                }

                const payload = await response.json();

                // Keep a slow response from overwriting the latest catalog results.
                if (loadCatalogRequestId !== this.loadCatalogRequestId) {
                    return;
                }

                this.catalogPresets = payload.data;
                this.catalogPagination = {
                    page: payload.meta.page,
                    perPage: payload.meta.per_page,
                    total: payload.meta.total,
                    totalPages: payload.meta.total_pages,
                };
            } catch {
                if (loadCatalogRequestId === this.loadCatalogRequestId) {
                    this.catalogError = 'Could not load presets.';
                }
            }
        },
        formatPrice(kopecks) {
            const price = BigInt(kopecks);

            return `${price / 100n},${(price % 100n).toString().padStart(2, '0')} ₽`;
        },
    },
});

app.config.compilerOptions.delimiters = ['[[', ']]'];
app.mount('#app');
