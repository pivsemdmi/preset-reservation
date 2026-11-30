<main id="products-app" class="container py-4" v-cloak>
    <h1>Products</h1>

    <p v-if="!isProductListLoading && productListError" class="alert alert-danger" role="alert">[[ productListError ]]</p>
    <p v-if="isProductListLoading" class="text-body-secondary" :class="{ 'visually-hidden': productList.length > 0 }" role="status">Loading products…</p>
    <p v-if="!isProductListLoading && !productListError && productList.length === 0" class="text-body-secondary">No products found.</p>

    <div class="table-responsive" v-if="!productListError && productList.length > 0" :class="{ 'opacity-50': isProductListLoading }" :aria-busy="isProductListLoading">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">Name</th>
                    <th scope="col" class="text-end">Price</th>
                    <th scope="col" class="text-end">Preset ID</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="product in productList" :key="product.id">
                    <td>[[ product.name ]]</td>
                    <td class="text-end text-nowrap">[[ formatPrice(product.price) ]]</td>
                    <td class="text-end">[[ product.preset_id === null ? '—' : product.preset_id ]]</td>
                </tr>
            </tbody>
        </table>
    </div>

    <nav v-if="productPagination.total > 0" aria-label="Product pages">
        <ul class="pagination pagination-sm justify-content-end">
            <li class="page-item" :class="{ disabled: isProductListLoading || productPagination.page <= 1 }"><button type="button" class="page-link" :disabled="isProductListLoading || productPagination.page <= 1" @click="loadProductList(productPagination.page - 1)">Previous</button></li>
            <li class="page-item disabled"><span class="page-link">Page [[ productPagination.page ]] of [[ productPagination.totalPages ]]</span></li>
            <li class="page-item" :class="{ disabled: isProductListLoading || productPagination.page >= productPagination.totalPages }"><button type="button" class="page-link" :disabled="isProductListLoading || productPagination.page >= productPagination.totalPages" @click="loadProductList(productPagination.page + 1)">Next</button></li>
        </ul>
    </nav>
</main>
<script type="module" src="/assets/products.js"></script>
