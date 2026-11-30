<template id="preset-preview-template">
    <section
        v-show="presetId !== null"
        id="preset-preview"
        class="card card-body mt-4"
        aria-labelledby="preset-preview-heading"
    >
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 id="preset-preview-heading" class="h4 mb-0">Preset preview</h2>
            <button type="button" class="btn btn-outline-secondary btn-sm" @click="$emit('close')">Close preview</button>
        </div>
        <p v-if="isPresetLoading" class="text-body-secondary" role="status">Loading preset products…</p>
        <p v-if="isPresetReserving" class="text-body-secondary" role="status">Reserving preset…</p>
        <p v-if="presetPreviewError" class="alert alert-danger" role="alert">[[ presetPreviewError ]]</p>
        <p v-if="presetReservationMessage" class="alert alert-success" role="status">
            [[ presetReservationMessage ]]
        </p>
        <p v-if="presetReservationError" class="alert alert-danger" role="alert">
            [[ presetReservationError ]]
        </p>
        <div v-if="presetPreview">
            <button
                v-if="presetPreview.status === 'available'"
                :disabled="isPresetReserving"
                type="button"
                class="btn btn-primary mb-3"
                @click="reservePreset"
            >Reserve preset</button>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <caption>Products in [[ presetPreview.name ]]</caption>
                    <thead>
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col">Sale price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(product, index) in presetPreview.products" :key="index">
                            <td>[[ product.name ]]</td>
                            <td>[[ formatPrice(product.price) ]]</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>
