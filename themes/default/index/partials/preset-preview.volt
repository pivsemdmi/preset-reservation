<template id="preset-preview-template">
    <dialog
        id="preset-preview"
        ref="modal"
        class="bg-transparent border-0 rounded-3 p-0"
        aria-labelledby="preset-preview-heading"
        closedby="any"
        @close="$emit('close')"
    >
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between gap-2">
                <h2 id="preset-preview-heading" class="h4 mb-0">Preset preview</h2>
                <form method="dialog">
                    <button class="btn-close" type="submit" aria-label="Close preview" autofocus></button>
                </form>
            </div>
            <div class="card-body">
                <p v-if="isPresetLoading" class="text-body-secondary" :class="{ 'visually-hidden': presetPreview }" role="status">Loading preset products…</p>
                <p v-if="isPresetReserving" class="text-body-secondary" role="status">Reserving preset…</p>
                <p v-if="presetPreviewError" class="alert alert-danger" role="alert">[[ presetPreviewError ]]</p>
                <p v-if="presetReservationMessage" class="alert alert-success" role="status">
                    [[ presetReservationMessage ]]
                </p>
                <p v-if="presetReservationError" class="alert alert-danger" role="alert">
                    [[ presetReservationError ]]
                </p>
                <div v-if="presetPreview">
                    <div class="table-responsive" :class="{ 'opacity-50': isPresetLoading }" :aria-busy="isPresetLoading">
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
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
                <form method="dialog">
                    <button class="btn btn-secondary" type="submit" autofocus>Close</button>
                </form>
                <button
                    v-if="presetPreview?.status === 'available'"
                    :disabled="isPresetReserving"
                    type="button"
                    class="btn btn-primary"
                    @click="reservePreset"
                >Reserve</button>
            </div>
        </div>
    </dialog>
</template>
