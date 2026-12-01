import { createApp } from './vue.esm-browser.prod.js';
import { fetchProducts } from './api/products.js';
import { formatPrice } from './utils/formatPrice.js';

const app = createApp({
    data() {
        return {
            apiToken: '',
            hasValidToken: false,
            productList: [],
            productPagination: {
                page: 1,
                perPage: 10,
                total: 0,
                totalPages: 0,
            },
            productListError: '',
            isProductListLoading: false,
            loadProductListRequestId: 0,
        };
    },

    computed: {
        getProductListStatus() {
            if (this.productList.length > 0) return 'table';

            return this.isProductListLoading ? 'loading' : 'empty';
        },
    },

    methods: {
        loadProducts(event) {
            if (this.isProductListLoading) return;

            const token = new FormData(event.currentTarget).get('token').trim();

            if (token !== this.apiToken) {
                this.apiToken = token;
                this.hasValidToken = false;
                this.productList = [];
                this.productListError = '';
            }

            return this.loadProductList(1);
        },

        loadProductList(page) {
            if (!this.apiToken || this.isProductListLoading) return;

            return this._loadProductList(page);
        },

        async _loadProductList(page = this.productPagination.page) {
            this.isProductListLoading = true;

            const loadProductListRequestId = ++this.loadProductListRequestId;
            const isRotten = () => loadProductListRequestId !== this.loadProductListRequestId;

            this.productListError = '';

            try {
                const response = await fetchProducts({
                    page,
                    per_page: this.productPagination.perPage,
                }, this.apiToken);
                if (isRotten()) return;

                switch (response.status) {
                    case 200: {
                        const payload = await response.json();
                        if (isRotten()) return;

                        this.productList = payload.data;
                        this.productPagination = {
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
                        this.productListError = 'The API token is missing or invalid.';
                        return;
                    }

                    case 403: {
                        this.hasValidToken = false;
                        this.productListError = 'Use a manager token to view products.';
                        return;
                    }

                    case 422: {
                        const payload = await response.json();
                        if (isRotten()) return;

                        if (payload.error?.code === 'PAGE_OUT_OF_RANGE') {
                            if (page === 1) throw new Error('The API reported the first page as out of range.');

                            return await this._loadProductList(1);
                        }

                        throw new Error('Product request failed.');
                    }

                    default: throw new Error('Product request failed.');
                }
            } catch {
                if (isRotten()) return;
                this.productListError = 'Could not load products.';
            } finally {
                if (isRotten()) return;
                this.isProductListLoading = false;
            }
        },

        formatPrice,
    },
});

app.config.compilerOptions.delimiters = ['[[', ']]'];
app.mount('#products-app');
