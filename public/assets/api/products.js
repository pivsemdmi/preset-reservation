export function fetchProducts(query) {
    const parameters = new URLSearchParams({
        page: query.page,
        per_page: query.per_page,
    });

    return fetch(`/api/products?${parameters}`);
}
