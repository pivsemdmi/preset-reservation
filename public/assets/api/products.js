import { fetchApi } from './fetchApi.js';

export function fetchProducts(query, token) {
    const parameters = new URLSearchParams({
        page: query.page,
        per_page: query.per_page,
    });

    return fetchApi(`/api/products?${parameters}`, token);
}
