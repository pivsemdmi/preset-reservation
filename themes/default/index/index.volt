<main id="app" class="container py-4" v-cloak>
    <h1>Preset catalog</h1>

    <preset-catalog
        ref="catalog"
        :preview-preset-id="previewPresetId"
        @select-preset="previewPreset"
    ></preset-catalog>

    <preset-preview
        :preset-id="previewPresetId"
        @close="closePreview"
        @reserved="refreshCatalog"
    ></preset-preview>
</main>
{{ partial('index/partials/preset-catalog') }}
{{ partial('index/partials/preset-preview') }}
<script type="module" src="/assets/home.js"></script>
