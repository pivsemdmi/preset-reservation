<main id="app" v-cloak>
    <h1>Preset catalog</h1>

    <label for="status">Status</label>
    <select id="status" v-model="catalogFilter.status" @change="loadCatalog(1)">
        <option value="">All</option>
        <option value="available">Available</option>
        <option value="reserved">Reserved</option>
    </select>
    <label for="sort">Sort by</label>
    <select id="sort" v-model="catalogSort.by" @change="loadCatalog(1)">
        <option value="total_price">Sum of product prices</option>
        <option value="product_count">Product count</option>
    </select>
    <label for="direction">Direction</label>
    <select id="direction" v-model="catalogSort.dir" @change="loadCatalog(1)">
        <option value="asc">Ascending</option>
        <option value="desc">Descending</option>
    </select>

    <p v-if="catalogError" role="alert">[[ catalogError ]]</p>
    <p v-if="catalogPresets.length === 0">No presets found.</p>

    <table v-else>
        <thead>
            <tr>
                <th scope="col">Name</th>
                <th scope="col">Status</th>
                <th scope="col">Products</th>
                <th scope="col">Sum of product prices</th>
                <th scope="col">Preset price</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="preset in catalogPresets" :key="preset.id">
                <td>[[ preset.name ]]</td>
                <td>[[ preset.status ]]</td>
                <td>[[ preset.product_count ]]</td>
                <td>[[ formatPrice(preset.total_price) ]]</td>
                <td>[[ formatPrice(preset.price) ]]</td>
            </tr>
        </tbody>
    </table>

    <nav v-if="catalogPagination.total > 0" aria-label="Preset pages">
        <button type="button" :disabled="catalogPagination.page <= 1" @click="loadCatalog(catalogPagination.page - 1)">Previous</button>
        <span>Page [[ catalogPagination.page ]] of [[ catalogPagination.totalPages ]]</span>
        <button type="button" :disabled="catalogPagination.page >= catalogPagination.totalPages" @click="loadCatalog(catalogPagination.page + 1)">Next</button>
    </nav>
</main>
<script type="module" src="/assets/home.js"></script>
