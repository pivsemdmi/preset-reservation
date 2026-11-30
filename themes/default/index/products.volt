<main id="products-app" v-cloak>
    <h1>Products</h1>

    <p v-if="!isProductListLoading && productListError" role="alert">[[ productListError ]]</p>
    <p v-if="isProductListLoading" role="status">Loading products…</p>
    <p v-if="!isProductListLoading && !productListError && productList.length === 0">No products found.</p>

    <table v-if="!isProductListLoading && !productListError && productList.length > 0">
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Price</th>
                <th scope="col">Preset ID</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="product in productList" :key="product.id">
                <td>[[ product.name ]]</td>
                <td>[[ formatPrice(product.price) ]]</td>
                <td>[[ product.preset_id === null ? '—' : product.preset_id ]]</td>
            </tr>
        </tbody>
    </table>

    <nav v-if="productPagination.total > 0" aria-label="Product pages">
        <button type="button" :disabled="isProductListLoading || productPagination.page <= 1" @click="loadProductList(productPagination.page - 1)">Previous</button>
        <span>Page [[ productPagination.page ]] of [[ productPagination.totalPages ]]</span>
        <button type="button" :disabled="isProductListLoading || productPagination.page >= productPagination.totalPages" @click="loadProductList(productPagination.page + 1)">Next</button>
    </nav>
</main>
<script type="module" src="/assets/products.js"></script>
