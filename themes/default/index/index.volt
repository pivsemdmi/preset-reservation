<main id="app" class="container py-4" v-cloak>
    <h1>Preset catalog</h1>

    <form class="mb-3" @submit.prevent="loadCatalog">
        <label class="form-label" for="catalog-token">API token</label>
        <div class="input-group">
            <input id="catalog-token" class="form-control" name="token" type="password" autocomplete="off" required pattern="\s*\S[\s\S]*">
            <button type="submit" class="btn btn-primary">Load catalog</button>
        </div>
    </form>

    <div v-if="apiToken" :key="apiToken">
        <preset-catalog
            :api-token="apiToken"
            ref="catalog"
            :preview-preset-id="previewPresetId"
            @select-preset="previewPreset"
        ></preset-catalog>

        <preset-preview
            :api-token="apiToken"
            :preset-id="previewPresetId"
            @close="closePreview"
            @reserved="refreshCatalog"
        ></preset-preview>
    </div>
</main>
{{ partial('index/partials/preset-catalog') }}
{{ partial('index/partials/preset-preview') }}
<script type="module" src="/assets/home.js"></script>
