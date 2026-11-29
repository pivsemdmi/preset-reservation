<main id="app" v-cloak>
    <h1>Preset catalog</h1>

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
</main>
