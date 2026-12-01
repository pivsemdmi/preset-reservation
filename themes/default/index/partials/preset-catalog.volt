<template id="preset-catalog-template">
    <p v-if="catalogError" class="alert alert-danger" role="alert">[[ catalogError ]]</p>

    <template v-if="hasValidToken">
        <div class="row g-3 mt-0 mb-4">
            <div class="col-sm">
                <label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" v-model="catalogFilter.status" @change="loadCatalog(1)">
                    <option value="">All</option>
                    <option value="available">Available</option>
                    <option value="reserved">Reserved</option>
                </select>
            </div>
            <div class="col-sm">
                <label class="form-label" for="sort">Sort by</label>
                <select class="form-select" id="sort" v-model="catalogSort.by" @change="loadCatalog(1)">
                    <option value="total_price">Total</option>
                    <option value="product_count">Products</option>
                </select>
            </div>
            <div class="col-sm">
                <label class="form-label" for="direction">Direction</label>
                <select class="form-select" id="direction" v-model="catalogSort.dir" @change="loadCatalog(1)">
                    <option value="asc">Ascending</option>
                    <option value="desc">Descending</option>
                </select>
            </div>
        </div>

        <p v-if="getListStatus === 'loading'" class="text-body-secondary" role="status">Loading presets…</p>
        <p v-if="getListStatus === 'empty'" class="text-body-secondary">No presets found.</p>

        <template v-if="getListStatus === 'table'">
            <div class="table-responsive" :class="{ 'opacity-50': isCatalogLoading }" :aria-busy="isCatalogLoading">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Products</th>
                            <th scope="col" class="text-end">Total</th>
                            <th scope="col" class="text-end">Price</th>
                            <th scope="col" class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="preset in catalogPresets" :key="preset.id">
                            <td>[[ preset.name ]]</td>
                            <td><span class="badge text-capitalize" :class="{ 'text-bg-success': preset.status === 'available',  'text-bg-secondary': preset.status !== 'available' }" >[[ preset.status ]]</span></td>
                            <td class="text-end">[[ preset.product_count ]]</td>
                            <td class="text-end text-nowrap">[[ formatPrice(preset.total_price) ]]</td>
                            <td class="text-end text-nowrap">[[ formatPrice(preset.price) ]]</td>
                            <td class="text-end">
                                <button
                                    type="button"
                                    class="btn btn-outline-primary btn-sm text-nowrap"
                                    :disabled="isCatalogLoading"
                                    :aria-label="'View products in ' + preset.name"
                                    :aria-expanded="previewPresetId === preset.id"
                                    aria-haspopup="dialog"
                                    aria-controls="preset-preview"
                                    @click="$emit('select-preset', preset.id)"
                                >View products</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav v-if="catalogPagination.total > 0" aria-label="Preset pages">
                <ul class="pagination pagination-sm justify-content-end">
                    <li class="page-item" :class="{ disabled: isCatalogLoading || catalogPagination.page <= 1 }"><button type="button" class="page-link" :disabled="isCatalogLoading || catalogPagination.page <= 1" @click="loadCatalog(catalogPagination.page - 1)">Previous</button></li>
                    <li class="page-item disabled"><span class="page-link">Page [[ catalogPagination.page ]] of [[ catalogPagination.totalPages ]]</span></li>
                    <li class="page-item" :class="{ disabled: isCatalogLoading || catalogPagination.page >= catalogPagination.totalPages }"><button type="button" class="page-link" :disabled="isCatalogLoading || catalogPagination.page >= catalogPagination.totalPages" @click="loadCatalog(catalogPagination.page + 1)">Next</button></li>
                </ul>
            </nav>
        </template>
    </template>
    <template v-else>
        <p v-if="isCatalogLoading" class="text-body-secondary" role="status">Loading presets…</p>
    </template>
</template>
