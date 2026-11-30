<template id="preset-preview-template">
    <section
        v-show="presetId !== null"
        id="preset-preview"
        aria-labelledby="preset-preview-heading"
    >
        <h2 id="preset-preview-heading">Preset preview</h2>
        <button type="button" @click="$emit('close')">Close preview</button>
        <p v-if="isPresetLoading" role="status">Loading preset products…</p>
        <p v-if="presetPreviewError" role="alert">[[ presetPreviewError ]]</p>
        <div v-if="presetPreview">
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
