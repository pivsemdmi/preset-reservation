<template id="preset-preview-template">
    <section
        v-show="presetId !== null"
        id="preset-preview"
        aria-labelledby="preset-preview-heading"
    >
        <h2 id="preset-preview-heading">Preset preview</h2>
        <button type="button" @click="$emit('close')">Close preview</button>
        <p v-if="isPresetLoading" role="status">Loading preset products…</p>
        <p v-if="isPresetReserving" role="status">Reserving preset…</p>
        <p v-if="presetPreviewError" role="alert">[[ presetPreviewError ]]</p>
        <p v-if="presetReservationMessage" role="status">
            [[ presetReservationMessage ]]
        </p>
        <p v-if="presetReservationError" role="alert">
            [[ presetReservationError ]]
        </p>
        <div v-if="presetPreview">
            <button
                v-if="presetPreview.status === 'available'"
                :disabled="isPresetReserving"
                type="button"
                @click="reservePreset"
            >Reserve preset</button>
            <table>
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
    </section>
</template>
