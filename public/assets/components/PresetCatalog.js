import { fetchPresets } from '../api/presets.js';
import { formatPrice } from '../utils/formatPrice.js';

export default {
    template: '#preset-catalog-template',

    props: {
        apiToken: {
            type: String,
            required: true,
        },

        previewPresetId: {
            type: Number,
            default: null,
        },
    },

    emits: ['select-preset'],

    expose: ['refreshCatalog'],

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
            hasValidToken: false,
            isCatalogLoading: false,
            loadCatalogRequestId: 0,
        };
    },

    computed: {
        getListStatus() {
            if (this.catalogPresets.length > 0) return 'table';

            return this.isCatalogLoading ? 'loading' : 'empty';
        },
    },

    mounted() {
        this.loadCatalog();
    },

    methods: {
        async loadCatalog(page = this.catalogPagination.page) {
            this.isCatalogLoading = true;

            const loadCatalogRequestId = ++this.loadCatalogRequestId;
            const isRotten = () => loadCatalogRequestId !== this.loadCatalogRequestId;

            this.catalogError = '';

            try {
                const response = await fetchPresets({
                    page,
                    per_page: this.catalogPagination.perPage,
                    sort: this.catalogSort.by,
                    direction: this.catalogSort.dir,
                    status: this.catalogFilter.status,
                }, this.apiToken);
                if (isRotten()) return;

                switch (response.status) {
                    case 200: {
                        const payload = await response.json();
                        if (isRotten()) return;

                        this.catalogPresets = payload.data;
                        this.catalogPagination = {
                            page: payload.meta.page,
                            perPage: payload.meta.per_page,
                            total: payload.meta.total,
                            totalPages: payload.meta.total_pages,
                        };
                        this.hasValidToken = true;
                        return;
                    }

                    case 401: {
                        this.hasValidToken = false;
                        this.catalogError = 'The API token is missing or invalid.';
                        return;
                    }

                    case 422: {
                        const payload = await response.json();
                        if (isRotten()) return;

                        if (payload.error?.code === 'PAGE_OUT_OF_RANGE') {
                            if (page === 1) throw new Error('The API reported the first page as out of range.');

                            return await this.loadCatalog(1);
                        }

                        throw new Error('Preset request failed.');
                    }

                    default: throw new Error('Preset request failed.');
                }
            } catch {
                if (isRotten()) return;
                this.catalogError = 'Could not load presets.';
            } finally {
                if (isRotten()) return;
                this.isCatalogLoading = false;
            }
        },

        refreshCatalog() {
            return this.loadCatalog();
        },

        formatPrice,
    },
};
