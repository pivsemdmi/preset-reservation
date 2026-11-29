<main id="app" v-cloak>
    <h1>Preset catalog</h1>

    <label for="status">Status</label>
    <select id="status" v-model="status" @change="fetchResponse(1)">
        <option value="">All</option>
        <option value="available">Available</option>
        <option value="reserved">Reserved</option>
    </select>
    <label for="sort">Sort by</label>
    <select id="sort" v-model="sort" @change="fetchResponse(1)">
        <option value="total_price">Sum of product prices</option>
        <option value="product_count">Product count</option>
    </select>
    <label for="direction">Direction</label>
    <select id="direction" v-model="direction" @change="fetchResponse(1)">
        <option value="asc">Ascending</option>
        <option value="desc">Descending</option>
    </select>

    <p v-if="error" role="alert">[[ error ]]</p>
    <p v-if="presets.length === 0">No presets found.</p>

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
            <tr v-for="preset in presets" :key="preset.id">
                <td>[[ preset.name ]]</td>
                <td>[[ preset.status ]]</td>
                <td>[[ preset.product_count ]]</td>
                <td>[[ formatPrice(preset.total_price) ]]</td>
                <td>[[ formatPrice(preset.price) ]]</td>
            </tr>
        </tbody>
    </table>

    <nav v-if="meta.total > 0" aria-label="Preset pages">
        <button type="button" :disabled="meta.page <= 1" @click="fetchResponse(meta.page - 1)">Previous</button>
        <span>Page [[ meta.page ]] of [[ meta.total_pages ]]</span>
        <button type="button" :disabled="meta.page >= meta.total_pages" @click="fetchResponse(meta.page + 1)">Next</button>
    </nav>
</main>
